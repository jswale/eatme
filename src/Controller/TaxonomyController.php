<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Recipie;
use App\Entity\Tag;
use App\Form\NameType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

/** Administration of categories and tags, which work the same way. */
class TaxonomyController extends AbstractController
{
    private const KINDS = [
        'category' => ['class' => Category::class, 'title' => 'Categories', 'label' => 'Category'],
        'tag' => ['class' => Tag::class, 'title' => 'Tags', 'label' => 'Tag'],
    ];

    public function __construct(private EntityManagerInterface $em)
    {
    }

    #[Route('/admin/category/list', name: 'categoryList', defaults: ['kind' => 'category'], methods: 'GET')]
    #[Route('/admin/tag/list', name: 'tagList', defaults: ['kind' => 'tag'], methods: 'GET')]
    public function list(string $kind): Response
    {
        return $this->render('taxonomy/list.html.twig', self::KINDS[$kind] + [
            'kind' => $kind,
            'items' => $this->em->getRepository(self::KINDS[$kind]['class'])->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/admin/category/create', name: 'categoryCreate', defaults: ['kind' => 'category'])]
    #[Route('/admin/tag/create', name: 'tagCreate', defaults: ['kind' => 'tag'])]
    #[Route('/admin/category/{id<\d+>}/edit', name: 'categoryUpdate', defaults: ['kind' => 'category'])]
    #[Route('/admin/tag/{id<\d+>}/edit', name: 'tagUpdate', defaults: ['kind' => 'tag'])]
    public function edit(Request $request, string $kind, ?int $id = null): Response
    {
        $class = self::KINDS[$kind]['class'];
        $item = null === $id ? new $class() : ($this->em->find($class, $id) ?? throw $this->createNotFoundException());

        $form = $this->createForm(NameType::class, $item, ['data_class' => $class])->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($item);
            $this->em->flush();

            return $this->redirectToRoute($kind.'List');
        }

        return $this->render('taxonomy/edit.html.twig', self::KINDS[$kind] + ['kind' => $kind, 'form' => $form, 'new' => null === $id]);
    }

    #[Route('/admin/category/{id<\d+>}/delete', name: 'categoryDelete', defaults: ['kind' => 'category'], methods: 'POST')]
    #[Route('/admin/tag/{id<\d+>}/delete', name: 'tagDelete', defaults: ['kind' => 'tag'], methods: 'POST')]
    #[IsCsrfTokenValid('delete')]
    public function delete(string $kind, int $id): Response
    {
        $item = $this->em->find(self::KINDS[$kind]['class'], $id) ?? throw $this->createNotFoundException();
        $recipies = $this->em->getRepository(Recipie::class);

        if ($item instanceof Tag) {
            $tagged = $recipies->createQueryBuilder('r')->where(':tag MEMBER OF r.tags')->setParameter('tag', $item)->getQuery()->getResult();
            foreach ($tagged as $recipie) {
                $recipie->removeTag($item);
            }
        } elseif ($recipies->count(['category' => $item])) {
            $this->addFlash('danger', 'Error.Category.used');

            return $this->redirectToRoute('categoryList');
        }
        $this->em->remove($item);
        $this->em->flush();

        return $this->redirectToRoute($kind.'List');
    }
}
