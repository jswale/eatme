<?php

namespace App\Controller;

use App\Entity\Image;
use App\Entity\Ingredient;
use App\Entity\IngredientGroup;
use App\Entity\Recipie;
use App\Entity\Step;
use App\Entity\StepGroup;
use App\Entity\User;
use App\Form\RecipieType;
use App\Repository\RecipieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

class RecipieController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        #[Autowire('%app.upload_dir%')] private string $uploadDir,
    ) {
    }

    #[Route('/admin/recipie/edit/{id<\d+>}', name: 'recipieCreateOUpdate')]
    public function edit(Request $request, TranslatorInterface $translator, #[CurrentUser] User $user, ?int $id = null): Response
    {
        if (null === $id) {
            $recipie = $this->newRecipie($user, $translator);
        } else {
            $recipie = $this->em->find(Recipie::class, $id) ?? throw $this->createNotFoundException();
            if ($recipie->user !== $user) {
                $this->denyAccessUnlessGranted('ROLE_ADMIN');
            }
        }

        // taken now: a removed image loses its id once flushed
        $filesBefore = [];
        foreach ($recipie->images as $image) {
            $filesBefore[$image->id] = $image->getFilename();
        }

        $form = $this->createForm(RecipieType::class, $recipie)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $uploads = [];
            $kept = [];
            foreach ($recipie->images as $image) {
                if ($image->file) {
                    // from the content, never from the name sent by the browser
                    $image->extension = $image->file->guessExtension();
                    $uploads[] = $image;
                } elseif ($image->id) {
                    $kept[] = $image->getFilename();
                }
            }
            if (null !== $id) {
                $recipie->updateDate = new \DateTime();
            }
            $this->em->persist($recipie);
            $this->em->flush();

            foreach ($uploads as $image) {
                $image->file->move($this->uploadDir, $image->getFilename());
                $kept[] = $image->getFilename();
            }
            $this->deleteFiles(array_diff($filesBefore, $kept));

            return $this->redirectToRoute('recipieDetail', ['id' => $recipie->id, 'name' => $recipie->getCleanName()]);
        }

        return $this->render('recipie/edit.html.twig', ['form' => $form, 'recipie' => $recipie]);
    }

    #[Route('/admin/recipie/delete/{id<\d+>}', name: 'recipieDelete', methods: 'POST')]
    #[IsGranted('ROLE_ADMIN')]
    #[IsCsrfTokenValid('delete')]
    public function delete(Recipie $recipie): Response
    {
        $files = array_map(static fn ($image) => $image->getFilename(), $recipie->images->toArray());
        foreach ($this->em->getRepository(Ingredient::class)->findBy(['ref' => $recipie]) as $ingredient) {
            $ingredient->ref = null;
        }
        $this->em->remove($recipie);
        $this->em->flush();
        $this->deleteFiles($files);

        return $this->redirectToRoute('recipies', ['page' => 1]);
    }

    #[Route('/admin/recipie/list', name: 'recipieManage', methods: 'GET')]
    public function manage(Request $request, RecipieRepository $recipies, #[CurrentUser] User $user): Response
    {
        // one manages one's own recipes, an administrator all of them
        $items = $recipies->findBy($this->isGranted('ROLE_ADMIN') ? [] : ['user' => $user], ['id' => 'DESC']);

        return $this->render('recipie/manage.html.twig', [
            'items' => $items,
            'favorites' => $recipies->favoriteIds($user),
        ]);
    }

    #[Route('/admin/recipie/favorite/{id<\d+>}', name: 'recipieFavorite', methods: 'POST')]
    #[IsCsrfTokenValid('favorite')]
    public function favorite(Request $request, Recipie $recipie, #[CurrentUser] User $user): Response
    {
        $recipie->fans->contains($user) ? $recipie->fans->removeElement($user) : $recipie->fans->add($user);
        $this->em->flush();

        // back where the heart was clicked, on this site only
        $back = (string) $request->headers->get('referer');

        return str_starts_with($back, $request->getSchemeAndHttpHost().'/')
            ? $this->redirect($back)
            : $this->redirectToRoute('recipieDetail', ['id' => $recipie->id, 'name' => $recipie->getCleanName()]);
    }

    #[Route('/admin/recipie/duplicate/{id<\d+>}', name: 'recipieDuplicate', methods: 'POST')]
    #[IsCsrfTokenValid('duplicate')]
    public function duplicate(Recipie $recipie, TranslatorInterface $translator, #[CurrentUser] User $user): Response
    {
        $copy = new Recipie();
        $copy->name = mb_substr($translator->trans('Recipie.copy', ['%name%' => $recipie->name]), 0, 255);
        $copy->user = $user;
        foreach (['description', 'quantity', 'duration', 'category'] as $field) {
            $copy->$field = $recipie->$field;
        }
        foreach ($recipie->tags as $tag) {
            $copy->addTag($tag);
        }
        foreach ($recipie->timers as $timer) {
            $new = clone $timer;
            $new->id = null;
            $copy->addTimer($new);
        }
        foreach ($recipie->ingredientGroups as $group) {
            $newGroup = new IngredientGroup();
            $newGroup->name = $group->name;
            foreach ($group->ingredients as $ingredient) {
                $new = clone $ingredient;
                $new->id = null;
                $new->recipie = null;
                $newGroup->addIngredient($new);
            }
            $copy->addIngredientGroup($newGroup);
        }
        foreach ($recipie->stepGroups as $group) {
            $newGroup = new StepGroup();
            $newGroup->name = $group->name;
            foreach ($group->steps as $step) {
                $new = clone $step;
                $new->id = null;
                $newGroup->addStep($new);
            }
            $copy->addStepGroup($newGroup);
        }
        $pictures = [];
        foreach ($recipie->images as $image) {
            // a picture of its own, so that deleting one recipe leaves the other whole
            $new = new Image();
            $new->name = $image->name;
            $new->extension = $image->extension;
            $copy->addImage($new);
            $pictures[] = [$image->getFilename(), $new];
        }
        $this->em->persist($copy);
        $this->em->flush();
        foreach ($pictures as [$source, $image]) {
            if (is_file($this->uploadDir.'/'.$source)) {
                copy($this->uploadDir.'/'.$source, $this->uploadDir.'/'.$image->getFilename());
            }
        }
        $this->addFlash('success', 'Recipie.duplicated');

        return $this->redirectToRoute('recipieCreateOUpdate', ['id' => $copy->id]);
    }

    private function newRecipie(User $user, TranslatorInterface $translator): Recipie
    {
        $recipie = new Recipie();
        $recipie->user = $user;

        $ingredients = new IngredientGroup();
        $ingredients->name = $translator->trans('Recipie.CreateOrUpdate.Field.IngredientGroup.name.default.0');
        $ingredients->addIngredient(new Ingredient());
        $recipie->addIngredientGroup($ingredients);

        $steps = new StepGroup();
        $steps->name = $translator->trans('Recipie.CreateOrUpdate.Field.StepGroup.name.default.0');
        $steps->addStep(new Step());
        $recipie->addStepGroup($steps);

        return $recipie;
    }

    private function deleteFiles(array $filenames): void
    {
        foreach ($filenames as $filename) {
            if (is_file($path = $this->uploadDir.'/'.$filename)) {
                unlink($path);
            }
        }
    }
}
