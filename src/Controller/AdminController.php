<?php

namespace App\Controller;

use App\Service\Normalizer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

class AdminController extends AbstractController
{
    #[Route('/admin/normalize', name: 'adminNormalize', methods: 'POST')]
    #[IsCsrfTokenValid('normalize')]
    public function normalize(Normalizer $normalizer): Response
    {
        $normalizer->normalize();

        return $this->redirectToRoute('homepage');
    }
}
