<?php

namespace App\Controller;

use App\Entity\Recipie;
use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

class UserController extends AbstractController
{
    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher)
    {
    }

    #[Route('/admin/user/list', name: 'userList', methods: 'GET')]
    public function list(UserRepository $users): Response
    {
        return $this->render('user/list.html.twig', ['users' => $users->findBy([], ['username' => 'ASC'])]);
    }

    #[Route('/admin/user/myAccount', name: 'myAccount')]
    public function myAccount(Request $request, #[CurrentUser] User $user): Response
    {
        $form = $this->createForm(UserType::class, $user)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->save($user, $form);

            return $this->redirectToRoute('myAccount');
        }

        return $this->renderAccount($user, $form, 'Menu.MyAccount');
    }

    #[Route('/admin/user/edit/{id<\d+>}', name: 'userCreateOrUpdate')]
    public function edit(Request $request, #[CurrentUser] User $current, ?int $id = null): Response
    {
        $user = null === $id ? new User() : ($this->em->find(User::class, $id) ?? throw $this->createNotFoundException());

        $form = $this->createForm(UserType::class, $user, ['with_role' => $user !== $current])->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->save($user, $form);

            return $this->redirectToRoute('userList');
        }

        return $this->renderAccount($user, $form, $id ? 'User.CreateOrUpdate.title.update' : 'User.CreateOrUpdate.title.create');
    }

    #[Route('/admin/user/{id<\d+>}/delete', name: 'userDelete', methods: 'POST')]
    #[IsCsrfTokenValid('delete')]
    public function delete(User $user, #[CurrentUser] User $current): Response
    {
        if ($user === $current) {
            $this->addFlash('danger', 'Error.User.self');

            return $this->redirectToRoute('userList');
        }
        // the recipes stay, signed with the name of their author
        foreach ($this->em->getRepository(Recipie::class)->findBy(['user' => $user]) as $recipie) {
            $recipie->author = $user->name;
            $recipie->user = null;
        }
        $this->em->remove($user);
        $this->em->flush();

        return $this->redirectToRoute('userList');
    }

    private function renderAccount(User $user, FormInterface $form, string $title): Response
    {
        $response = $this->render('user/edit.html.twig', ['form' => $form, 'title' => $title]);
        // a rejected input stays on the object: on one's own account it would end the session
        if ($form->isSubmitted() && $user->id) {
            $this->em->refresh($user);
        }

        return $response;
    }

    private function save(User $user, FormInterface $form): void
    {
        if ($password = $form->get('plainPassword')->getData()) {
            $user->password = $this->hasher->hashPassword($user, $password);
            $user->salt = '';
        }
        $this->em->persist($user);
        $this->em->flush();
    }
}
