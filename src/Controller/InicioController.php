<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InicioController extends AbstractController
{
    /** R32: a entrada do produto é uma propaganda. */
    #[Route('/', name: 'inicio', methods: ['GET'])]
    public function __invoke(): Response
    {
        return $this->render('inicio.html.twig');
    }
}
