<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Recipie;
use App\Entity\Tag;
use App\Entity\User;
use App\Repository\RecipieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/** Public pages, on the same URLs as the former site. */
class SiteController extends AbstractController
{
    public function __construct(private RecipieRepository $recipies)
    {
    }

    #[Route('/', name: 'homepage', methods: 'GET')]
    #[Route('/recettes/page/{page<\d+>}', name: 'recipies', methods: 'GET')]
    public function library(Request $request, EntityManagerInterface $em, int $page = 1): Response
    {
        $user = $this->getUser();
        $filters = [
            'q' => trim($request->query->getString('q')),
            'category' => $request->query->getInt('category'),
            'quick' => $request->query->getBoolean('quick'),
            'fav' => $user && $request->query->getBoolean('fav'),
            'sort' => $request->query->getString('sort', 'new'),
        ];

        return $this->render('library.html.twig', [
            'filters' => $filters,
            'total' => $this->recipies->count(),
            'categories' => $em->getRepository(Category::class)->findBy([], ['name' => 'ASC']),
            'searchResult' => $this->recipies->filter($filters['q'], $filters['category'], $filters['quick'], $filters['fav'] ? $user : null, $filters['sort'], $page),
            'favorites' => $this->recipies->favoriteIds($user),
        ]);
    }

    #[Route('/rss', name: 'rss', methods: 'GET')]
    public function rss(): Response
    {
        $response = $this->render('rss.xml.twig', ['searchResult' => $this->recipies->latest(1)]);
        $response->headers->set('Content-Type', 'application/rss+xml; charset=UTF-8');

        return $response;
    }

    #[Route('/recettes/detail/{id<\d+>}/{name}', name: 'recipieDetail', methods: 'GET')]
    public function detail(Recipie $recipie): Response
    {
        return $this->render('recipie/detail.html.twig', ['recipie' => $recipie, 'favorites' => $this->recipies->favoriteIds($this->getUser())]);
    }

    #[Route('/random', name: 'random', methods: 'GET')]
    public function random(): Response
    {
        $recipie = $this->recipies->random();

        return $recipie
            ? $this->redirectToRoute('recipieDetail', ['id' => $recipie->id, 'name' => $recipie->getCleanName()])
            : $this->redirectToRoute('homepage');
    }

    #[Route('/user/{id<\d+>}/{name}/page/{page<\d+>}', name: 'user', methods: 'GET')]
    public function byUser(User $user, int $page): Response
    {
        return $this->list($this->recipies->byUser($user, $page), ['currentUser' => $user]);
    }

    #[Route('/categories/{id<\d+>}/{name}/page/{page<\d+>}', name: 'categories', methods: 'GET')]
    public function byCategory(Category $category, int $page): Response
    {
        return $this->list($this->recipies->byCategory($category, $page), ['currentCategory' => $category]);
    }

    #[Route('/tags/{id<\d+>}/{name}/page/{page<\d+>}', name: 'tags', methods: 'GET')]
    public function byTag(Tag $tag, int $page): Response
    {
        return $this->list($this->recipies->byTag($tag, $page), ['currentTag' => $tag]);
    }

    #[Route('/advancedSearch', name: 'searchByIngredient', methods: 'GET')]
    public function searchForm(EntityManagerInterface $em): Response
    {
        return $this->render('search.html.twig', ['categories' => $em->getRepository(Category::class)->findBy([], ['name' => 'ASC'])]);
    }

    #[Route('/advancedSearch', name: 'doAdvancedSearch', methods: 'POST')]
    public function doAdvancedSearch(Request $request, EntityManagerInterface $em): Response
    {
        $category = $em->find(Category::class, $request->request->getInt('category')) ?? throw $this->createNotFoundException();

        $query = '';
        foreach (['avec' => '+', 'sans' => '-'] as $field => $sign) {
            foreach ($request->request->all($field) as $name) {
                // "+" and "-" separate the terms in the URL: a hyphen of the name becomes the LIKE wildcard "_"
                if (\is_string($name) && '' !== $name = trim(str_replace(['+', '-', '/'], [' ', '_', ' '], $name))) {
                    $query .= $sign.$name;
                }
            }
        }

        return '' === $query
            ? $this->redirectToRoute('categories', ['id' => $category->id, 'name' => str_replace(['/', ' '], '-', $category->name), 'page' => 1])
            : $this->redirectToRoute('advancedSearch', ['categoryId' => $category->id, 'query' => $query, 'page' => 1]);
    }

    #[Route('/advancedSearch/{categoryId<\d+>}/{query}/page/{page<\d+>}', name: 'advancedSearch', methods: 'GET')]
    public function advancedSearch(int $categoryId, string $query, int $page, EntityManagerInterface $em): Response
    {
        $category = $em->find(Category::class, $categoryId) ?? throw $this->createNotFoundException();

        // "+flour+egg-milk": wanted terms start with "+", unwanted ones with "-"
        preg_match_all('/([+-])([^+-]+)/u', $query, $matches, \PREG_SET_ORDER);
        $terms = ['+' => [], '-' => []];
        foreach ($matches as [, $sign, $name]) {
            $terms[$sign][] = $name;
        }

        return $this->list($this->recipies->byIngredients($category, $terms['+'], $terms['-'], $page), [
            'currentAdvancedQuery' => $query,
            'include' => $terms['+'],
            'exclude' => $terms['-'],
            'category' => $category,
        ]);
    }

    #[Route('/search', name: 'doSearch', methods: ['GET', 'POST'])]
    public function doSearch(Request $request): Response
    {
        $query = trim((string) ($request->request->get('query') ?? $request->query->get('query')));

        return '' === $query
            ? $this->redirectToRoute('homepage')
            : $this->redirectToRoute('search', ['query' => $query, 'page' => 1]);
    }

    #[Route('/search/{query}/page/{page<\d+>}', name: 'search', requirements: ['query' => '.+'], methods: 'GET')]
    public function search(string $query, int $page): Response
    {
        return $this->list($this->recipies->byText($query, $page), ['currentQuery' => $query]);
    }

    #[Route('/login', name: 'login')]
    public function login(AuthenticationUtils $authentication): Response
    {
        return $this->render('login.html.twig', [
            'error' => $authentication->getLastAuthenticationError(),
            'username' => $authentication->getLastUsername(),
        ]);
    }

    private function list(array $searchResult, array $context = []): Response
    {
        return $this->render('recipie/list.html.twig', ['searchResult' => $searchResult, 'favorites' => $this->recipies->favoriteIds($this->getUser())] + $context);
    }
}
