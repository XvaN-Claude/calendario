<?php

namespace App\Controller;

use App\Entity\Calendario;
use App\Entity\Conta;
use App\Entity\Papel;
use App\Entity\Participante;
use App\Entity\TipoCalendario;
use App\Servico\Acesso;
use App\Servico\Entrada;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

/** Os calendários de quem entrou (R01, R03, R33). */
#[Route('/meus')]
final class MeusController extends AbstractController
{
    #[Route('', name: 'meus', methods: ['GET'])]
    public function ver(EntityManagerInterface $em, Entrada $entrada, #[CurrentUser] Conta $conta): Response
    {
        return $this->render('meus.html.twig', [
            'participacoes' => $em->createQuery('SELECT p, c FROM '.Participante::class.' p JOIN p.calendario c WHERE p.conta = :conta ORDER BY c.nome')->setParameter('conta', $conta->id, 'uuid')->getResult(),
            'pode_criar' => $entrada->podeCriar($conta),
            'tipos' => TipoCalendario::cases(),
        ]);
    }

    #[Route('', methods: ['POST'])]
    #[IsCsrfTokenValid('app')]
    public function criar(Request $request, EntityManagerInterface $em, Entrada $entrada, #[CurrentUser] Conta $conta): Response
    {
        if (!$entrada->podeCriar($conta)) {
            throw $this->createNotFoundException();
        }
        $nome = mb_substr(trim($request->request->getString('nome')), 0, 120);
        $tipo = TipoCalendario::tryFrom($request->request->getString('tipo'));
        if (!$nome || !$tipo) {
            $this->addFlash('erro', 'Dê um nome e escolha para quem é o calendário.');

            return $this->redirectToRoute('meus');
        }
        $em->persist($calendario = new Calendario($conta, $nome, $tipo));
        $em->persist(new Participante($calendario, $conta, Papel::Dono));
        $em->flush();

        return $this->redirectToRoute('cuidar', ['id' => $calendario->id]);
    }
}
