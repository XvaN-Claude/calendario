<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InicioController extends AbstractController
{
    /** R32: a entrada do produto é uma propaganda. */
    #[Route('/', name: 'inicio', methods: ['GET'])]
    public function inicio(): Response
    {
        return $this->render('inicio.html.twig');
    }

    /** R27, R29: o que é guardado, quem vê e como pedir para sair. */
    #[Route('/privacidade', name: 'privacidade', methods: ['GET'])]
    public function privacidade(string $contato): Response
    {
        return $this->render('privacidade.html.twig', ['contato' => $contato]);
    }
}
