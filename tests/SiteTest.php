<?php

namespace App\Tests;

use App\Command\CreateAdminCommand;
use App\Entity\Category;
use App\Entity\Recipie;
use App\Entity\Tag;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class SiteTest extends WebTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private KernelBrowser $client;
    private array $temporaryFiles = [];

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();

        $this->em()->getConfiguration()->setUseSchemaEditorApi(true);
        $schema = new SchemaTool($this->em());
        $schema->dropDatabase();
        $schema->createSchema($this->em()->getMetadataFactory()->getAllMetadata());

        // a user as the former site stored it: salted sha512, 5000 iterations, base64
        $admin = new User();
        $admin->username = 'admin';
        $admin->name = 'Chef';
        $admin->admin = true;
        $admin->salt = md5('salt');
        $salted = 'password{'.$admin->salt.'}';
        $digest = hash('sha512', $salted, true);
        for ($i = 1; $i < 5000; ++$i) {
            $digest = hash('sha512', $digest.$salted, true);
        }
        $admin->password = base64_encode($digest);

        $category = new Category();
        $category->name = 'Dessert';

        $this->em()->persist($admin);
        $this->em()->persist($category);
        $this->em()->flush();
    }

    protected function tearDown(): void
    {
        foreach ($this->em()->getRepository(Recipie::class)->findAll() as $recipie) {
            foreach ($recipie->images as $image) {
                @unlink($this->uploadDir().'/'.$image->getFilename());
            }
        }
        array_map(static fn (string $file) => @unlink($file), $this->temporaryFiles);
        parent::tearDown();
    }

    public function testVisitorsReadButDoNotWrite(): void
    {
        foreach (['/', '/recettes/page/1', '/rss', '/login', '/advancedSearch', '/search/x/page/1'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
        foreach (['/admin/recipie/edit', '/admin/user/list', '/admin/tag/list', '/admin/user/myAccount'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseRedirects('http://localhost/login', null, $url);
        }
        $this->client->request('GET', '/random');
        self::assertResponseRedirects('/');
        $this->client->request('GET', '/recettes/detail/99/x');
        self::assertResponseStatusCodeSame(404);
    }

    public function testFormerPasswordIsAcceptedThenRehashed(): void
    {
        $this->login('password');
        self::assertResponseRedirects('http://localhost/');

        $admin = $this->user('admin');
        self::assertSame('', $admin->salt);
        self::assertTrue(password_verify('password', $admin->password));
    }

    public function testRecipeLifeCycle(): void
    {
        $this->login('password');

        $recipie = $this->createRecipie();
        self::assertSame('Tarte', $recipie->name);
        self::assertSame(['sucre', 'four'], $recipie->tags->map(fn (Tag $tag) => $tag->name)->getValues());
        self::assertSame(200.5, $recipie->ingredientGroups->first()->ingredients->first()->quantity);
        self::assertSame('mélanger', $recipie->stepGroups->first()->steps->first()->description);
        $picture = $this->uploadDir().'/'.$recipie->images->first()->getFilename();
        self::assertFileExists($picture);
        self::assertStringEndsWith('.png', $picture);

        foreach (['/', '/recettes/page/1', '/recettes/detail/'.$recipie->id.'/Tarte', '/search/farine/page/1', '/tags/1/sucre/page/1', '/categories/1/Dessert/page/1', '/user/1/Chef/page/1', '/rss'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
            if ('/' !== $url) {
                self::assertStringContainsString('Tarte', $this->client->getResponse()->getContent(), $url);
            }
        }
        $this->assertFound('+farine', 1);
        $this->assertFound('+farine-beurre', 1);
        $this->assertFound('+beurre', 0);
        $this->assertFound('-farine', 0);

        // edit: drop the picture, the timer, the steps and one tag, keep the ingredients
        $form = $this->client->request('GET', '/admin/recipie/edit/'.$recipie->id)->selectButton('Valider')->form();
        $values = $form->getPhpValues();
        $values['recipie']['name'] = 'Tarte 2';
        $values['recipie']['tags'] = 'four';
        unset($values['recipie']['images'], $values['recipie']['timers'], $values['recipie']['stepGroups']);
        $this->client->request('POST', $form->getUri(), $values);
        self::assertResponseRedirects('/recettes/detail/'.$recipie->id.'/Tarte-2');

        $this->em()->clear();
        $recipie = $this->em()->find(Recipie::class, $recipie->id);
        self::assertCount(0, $recipie->images);
        self::assertCount(0, $recipie->timers);
        self::assertCount(0, $recipie->stepGroups);
        self::assertCount(1, $recipie->tags);
        self::assertCount(1, $recipie->ingredientGroups->first()->ingredients);
        self::assertNotNull($recipie->updateDate);
        self::assertFileDoesNotExist($picture);

        // a deletion needs the token of the page
        $this->client->request('POST', '/admin/recipie/delete/'.$recipie->id);
        self::assertNotNull($this->em()->find(Recipie::class, $recipie->id));
        $crawler = $this->client->request('GET', '/recettes/detail/'.$recipie->id.'/x');
        $this->client->submit($crawler->selectButton('Supprimer définitivement cette recette')->form());
        $this->em()->clear();
        self::assertSame(0, $this->em()->getRepository(Recipie::class)->count());
    }

    public function testOnlyPicturesCanBeUploaded(): void
    {
        $this->login('password');
        $this->submitRecipie($this->upload('<?php echo 1;', 'evil.php', 'image/png'));

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->em()->getRepository(Recipie::class)->count());
    }

    public function testAdministration(): void
    {
        $this->login('password');
        $recipie = $this->createRecipie();

        $this->client->request('GET', '/admin/tag/create');
        $this->client->submitForm('Valider', ['name[name]' => 'rapide']);
        self::assertResponseRedirects('/admin/tag/list');

        // a used tag can be deleted, a used category cannot
        $crawler = $this->client->request('GET', '/admin/tag/list');
        $this->client->submit($crawler->filter('form[action="/admin/tag/1/delete"]')->form());
        self::assertResponseRedirects('/admin/tag/list');
        $crawler = $this->client->request('GET', '/admin/category/list');
        $this->client->submit($crawler->filter('form[action="/admin/category/1/delete"]')->form());
        self::assertSame(1, $this->em()->getRepository(Category::class)->count());

        $this->client->request('GET', '/admin/user/edit');
        $this->client->submitForm('Valider', ['user[username]' => 'bob', 'user[name]' => 'Bob', 'user[plainPassword][first]' => 'secret', 'user[plainPassword][second]' => 'secret']);
        self::assertResponseRedirects('/admin/user/list');

        // bob may not touch the recipe of someone else, nor the administration
        $this->client->loginUser($this->user('bob'));
        $this->client->request('GET', '/admin/recipie/edit/'.$recipie->id);
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/admin/user/list');
        self::assertResponseStatusCodeSame(403);

        $this->client->loginUser($this->user('admin'));
        $crawler = $this->client->request('GET', '/');
        $this->client->submit($crawler->filter('form[action="/admin/normalize"]')->form());
        self::assertResponseRedirects('/');
        $this->em()->clear();
        $recipie = $this->em()->find(Recipie::class, $recipie->id);
        self::assertSame('Mélanger.', $recipie->stepGroups->first()->steps->first()->description);
        self::assertSame('10 minutes', $recipie->timers->first()->value);
        self::assertSame('Farine', $recipie->ingredientGroups->first()->ingredients->first()->name);
        self::assertSame('c. à soupe', $recipie->ingredientGroups->first()->ingredients->first()->unit);
    }

    public function testMistakesDoNotLockAnyoneOut(): void
    {
        $this->login('password');

        // a rejected account form keeps the session
        $this->client->request('GET', '/admin/user/myAccount');
        $this->client->submitForm('Valider', ['user[username]' => '']);
        self::assertResponseStatusCodeSame(422);
        $this->client->request('GET', '/admin/user/list');
        self::assertResponseIsSuccessful();

        // an administrator cannot demote himself
        $this->client->request('GET', '/admin/user/edit/'.$this->user('admin')->id);
        self::assertSelectorNotExists('[name="user[admin]"]');
        $this->client->submitForm('Valider', ['user[name]' => 'Cheffe']);
        self::assertTrue($this->user('admin')->admin);

        // a name made of punctuation still has an address
        $recipie = new Recipie();
        $recipie->name = '"&"';
        self::assertSame('recette', $recipie->getCleanName());
    }

    public function testLibraryFiltersFavoritesAndCopies(): void
    {
        $this->login('password');
        $recipie = $this->createRecipie();

        foreach (['' => 1, 'q=farine' => 1, 'q=sucre' => 1, 'q=caviar' => 0, 'quick=1' => 0, 'category=1&sort=time' => 1, 'category=9' => 0, 'fav=1' => 0, 'sort=name' => 1] as $query => $expected) {
            self::assertCount($expected, $this->client->request('GET', '/?'.$query)->filter('article.recipie'), $query);
        }

        // favourite, then not
        $crawler = $this->client->request('GET', '/');
        $this->client->submit($crawler->filter('article.recipie form')->form());
        self::assertCount(1, $this->client->request('GET', '/?fav=1')->filter('article.recipie'));
        $this->client->submit($this->client->request('GET', '/')->filter('article.recipie form')->form());
        self::assertCount(0, $this->client->request('GET', '/?fav=1')->filter('article.recipie'));
        $this->client->request('POST', '/admin/recipie/favorite/'.$recipie->id);
        self::assertCount(0, $this->client->request('GET', '/?fav=1')->filter('article.recipie'), 'without the token');

        // a copy is complete and has a picture of its own
        $crawler = $this->client->request('GET', '/admin/recipie/list');
        self::assertCount(1, $crawler->filter('tbody tr'));
        $this->client->submit($crawler->filter('form[action="/admin/recipie/duplicate/'.$recipie->id.'"]')->form());
        self::assertResponseRedirects();
        $this->em()->clear();
        [$original, $copy] = $this->em()->getRepository(Recipie::class)->findBy([], ['id' => 'ASC']);
        self::assertSame('Tarte (copie)', $copy->name);
        self::assertCount(2, $copy->tags);
        self::assertSame(200.5, $copy->ingredientGroups->first()->ingredients->first()->quantity);
        self::assertSame('mélanger', $copy->stepGroups->first()->steps->first()->description);
        self::assertFileExists($this->uploadDir().'/'.$copy->images->first()->getFilename());
        self::assertNotSame($original->images->first()->getFilename(), $copy->images->first()->getFilename());
        $this->client->request('GET', '/recettes/detail/'.$copy->id.'/x');
        self::assertSelectorTextContains('[data-recipie-target="servings"]', '4');
    }

    public function testStepsAreReordered(): void
    {
        $this->login('password');
        $id = $this->createRecipie()->id;

        $edit = function (array $steps) use ($id): array {
            $form = $this->client->request('GET', '/admin/recipie/edit/'.$id)->selectButton('Valider')->form();
            $values = $form->getPhpValues();
            $values['recipie']['stepGroups'][0]['steps'] = $steps;
            $this->client->request('POST', $form->getUri(), $values);
            self::assertResponseRedirects();
            $this->em()->clear();

            return $this->em()->find(Recipie::class, $id)->stepGroups->first()->steps->map(fn ($step) => $step->description)->getValues();
        };

        self::assertSame(['un', 'deux'], $edit([['description' => 'un'], ['description' => 'deux']]));
        // the lines are sent in the order of the screen, with their former numbers
        self::assertSame(['deux', 'trois', 'un'], $edit([1 => ['description' => 'deux'], 2 => ['description' => 'trois'], 0 => ['description' => 'un']]));
    }

    public function testAccountsCanBeChangedAndDeleted(): void
    {
        $this->login('password');
        $id = $this->createRecipie()->id;
        $this->createUser('bob');
        $bob = $this->user('bob');

        // a new password replaces the former one
        $this->client->loginUser($bob);
        $this->client->request('GET', '/admin/user/myAccount');
        $this->client->submitForm('Valider', ['user[plainPassword][first]' => 'nouveau secret', 'user[plainPassword][second]' => 'autre']);
        self::assertResponseStatusCodeSame(422);
        $this->client->submitForm('Valider', ['user[plainPassword][first]' => 'nouveau secret', 'user[plainPassword][second]' => 'nouveau secret']);
        self::assertResponseRedirects('/admin/user/myAccount');
        self::assertTrue(password_verify('nouveau secret', $this->user('bob')->password));

        // the recipes of a deleted user stay, signed with their name
        $this->em()->clear();
        $recipie = $this->em()->find(Recipie::class, $id);
        $recipie->user = $this->em()->getRepository(User::class)->findOneBy(['username' => 'bob']);
        $this->em()->flush();

        $this->client->loginUser($this->user('admin'));
        $crawler = $this->client->request('GET', '/admin/user/list');
        // one cannot delete oneself
        $this->client->submit($crawler->filter('form[action="/admin/user/'.$this->user('admin')->id.'/delete"]')->form());
        self::assertNotNull($this->user('admin'));
        $crawler = $this->client->request('GET', '/admin/user/list');
        $this->client->submit($crawler->filter('form[action="/admin/user/'.$this->user('bob')->id.'/delete"]')->form());
        self::assertResponseRedirects('/admin/user/list');
        self::assertSame(0, $this->em()->getRepository(User::class)->count(['username' => 'bob']));
        $recipie = $this->em()->find(Recipie::class, $id);
        self::assertNull($recipie->user);
        self::assertSame('bob', $recipie->author);
    }

    public function testMembersOnlyManageTheirOwnRecipes(): void
    {
        $this->login('password');
        $id = $this->createRecipie()->id;
        $this->createUser('bob');
        $this->client->loginUser($this->user('bob'));

        self::assertCount(0, $this->client->request('GET', '/admin/recipie/list')->filter('[data-table-target="row"]'));
        $this->client->request('GET', '/recettes/detail/'.$id.'/x');
        self::assertSelectorNotExists('form[action="/admin/recipie/delete/'.$id.'"]');
        $this->client->request('POST', '/admin/recipie/delete/'.$id);
        self::assertNotNull($this->em()->find(Recipie::class, $id));
        $this->client->loginUser($this->user('bob'));

        // a copy belongs to the one who made it
        $crawler = $this->client->request('GET', '/recettes/detail/'.$id.'/x');
        $this->client->submit($crawler->filter('form[action="/admin/recipie/duplicate/'.$id.'"]')->form());
        self::assertResponseRedirects();
        self::assertCount(1, $this->client->request('GET', '/admin/recipie/list')->filter('[data-table-target="row"]'));
    }

    public function testCategoriesAreCreatedRenamedAndDeleted(): void
    {
        $this->login('password');

        $this->client->request('GET', '/admin/category/create');
        $this->client->submitForm('Valider', ['name[name]' => 'Soupe']);
        self::assertResponseRedirects('/admin/category/list');
        $id = $this->em()->getRepository(Category::class)->findOneBy(['name' => 'Soupe'])->id;

        $this->client->request('GET', '/admin/category/'.$id.'/edit');
        $this->client->submitForm('Valider', ['name[name]' => 'Potage']);
        $this->em()->clear();
        self::assertSame('Potage', $this->em()->find(Category::class, $id)->name);

        // unused, it can go
        $crawler = $this->client->request('GET', '/admin/category/list');
        $this->client->submit($crawler->filter('form[action="/admin/category/'.$id.'/delete"]')->form());
        $this->em()->clear();
        self::assertNull($this->em()->find(Category::class, $id));
    }

    public function testTheLibraryIsSplitInPages(): void
    {
        for ($i = 1; $i <= 13; ++$i) {
            $recipie = new Recipie();
            $recipie->name = sprintf('Plat %02d', $i);
            $recipie->category = $this->em()->getRepository(Category::class)->findOneBy([]);
            $this->em()->persist($recipie);
        }
        $this->em()->flush();

        self::assertCount(12, $this->client->request('GET', '/?sort=name')->filter('article.recipie'));
        $second = $this->client->request('GET', '/recettes/page/2?sort=name');
        self::assertCount(1, $second->filter('article.recipie'));
        self::assertStringContainsString('Plat 13', $second->filter('article.recipie')->text());
        // the pages keep the filters
        self::assertStringContainsString('sort=name', $second->filter('.pagination a')->first()->attr('href'));
    }

    public function testTheDeploymentUpdatesTheDatabase(): void
    {
        $call = function (int $time, string $secret): int {
            $signature = hash_hmac('sha256', 'migrate:'.$time, $secret);
            $this->client->request('POST', '/_deploy/migrate', server: ['HTTP_X_DEPLOY_SIGNATURE' => $time.':'.$signature]);

            return $this->client->getResponse()->getStatusCode();
        };
        $secret = static::getContainer()->getParameter('kernel.secret');
        // a database as the former site left it
        $connection = $this->em()->getConnection();
        $connection->executeStatement('DROP TABLE IF EXISTS doctrine_migration_versions');
        $connection->executeStatement('DROP TABLE eatme_favorite');
        $connection->executeStatement('ALTER TABLE eatme_recipie DROP COLUMN duration');

        self::assertSame(404, $call(time(), 'guess'));
        self::assertSame(404, $call(time() - 3600, $secret), 'an old request');
        $this->client->request('POST', '/_deploy/migrate');
        self::assertResponseStatusCodeSame(404);
        self::assertFalse($connection->createSchemaManager()->tablesExist(['eatme_favorite']));

        self::assertSame(200, $call(time(), $secret), $this->client->getResponse()->getContent());
        self::assertTrue($connection->createSchemaManager()->tablesExist(['eatme_favorite']));
        self::assertArrayHasKey('duration', $connection->createSchemaManager()->listTableColumns('eatme_recipie'));
        self::assertSame(200, $call(time(), $secret), 'nothing left to do');
    }

    public function testCommandsPrepareANewSite(): void
    {
        $application = new Application(static::$kernel);

        $categories = new CommandTester($application->find('app:load-categories'));
        $categories->execute([]);
        $categories->execute([]);
        // "Dessert" was there already, and a second run adds nothing
        self::assertSame(8, $this->em()->getRepository(Category::class)->count());

        // the hidden question cannot be answered by a test on Windows, so the console is replaced
        $command = static::getContainer()->get(CreateAdminCommand::class);
        $run = function (string $password) use ($command): int {
            $io = $this->createStub(SymfonyStyle::class);
            $io->method('askHidden')->willReturn($password);

            return $command($io, 'root');
        };
        self::assertSame(1, $run('court'));
        self::assertSame(0, $run('assez long'));
        self::assertTrue($this->user('root')->admin);
        self::assertTrue(password_verify('assez long', $this->user('root')->password));
        self::assertSame(1, $run('assez long'), 'the user exists');
    }

    private function createUser(string $username): void
    {
        $user = new User();
        $user->username = $user->name = $username;
        $user->password = 'unused';
        $user->salt = '';
        $this->em()->persist($user);
        $this->em()->flush();
    }

    private function createRecipie(): Recipie
    {
        $this->submitRecipie($this->upload(base64_decode(self::PNG), 'photo.jpg', 'image/jpeg'));
        self::assertResponseRedirects();
        $this->em()->clear();

        return $this->em()->getRepository(Recipie::class)->findOneBy([]);
    }

    private function submitRecipie(UploadedFile $file): void
    {
        $form = $this->client->request('GET', '/admin/recipie/edit')->selectButton('Valider')->form();
        $values = $form->getPhpValues();
        $values['recipie'] = array_replace($values['recipie'], [
            'name' => 'Tarte',
            'quantity' => '4',
            'category' => '1',
            'tags' => 'sucre, four, Sucre',
            'images' => [['name' => 'photo']],
            'timers' => [['name' => 'cuisson', 'value' => '10min']],
        ]);
        $values['recipie']['ingredientGroups'][0]['ingredients'][0] = ['name' => 'farine', 'quantity' => '200.5', 'unit' => 'cs', 'ref' => ''];
        $values['recipie']['stepGroups'][0]['steps'][0] = ['description' => 'mélanger'];

        $this->client->request('POST', $form->getUri(), $values, ['recipie' => ['images' => [['file' => $file]]]]);
    }

    private function upload(string $content, string $name, string $mimeType): UploadedFile
    {
        $this->temporaryFiles[] = $path = tempnam(sys_get_temp_dir(), 'eatme');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, $mimeType, null, true);
    }

    private function assertFound(string $query, int $expected): void
    {
        $crawler = $this->client->request('GET', '/advancedSearch/1/'.rawurlencode($query).'/page/1');
        self::assertCount($expected, $crawler->filter('article.recipie'), $query);
    }

    private function login(string $password): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Valider', ['_username' => 'admin', '_password' => $password]);
    }

    private function user(string $username): User
    {
        $this->em()->clear();

        return $this->em()->getRepository(User::class)->findOneBy(['username' => $username]);
    }

    private function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    private function uploadDir(): string
    {
        return static::getContainer()->getParameter('app.upload_dir');
    }
}
