<?php

namespace App\Controller;

use App\Entity\Conta;
use App\Entity\Papel;
use App\Entity\Participante;
use App\Entity\Pessoa;
use App\Servico\Acesso;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Convite pessoal: liga a conta de quem abre ao nome no calendário (R39). */
#[Route('/convite/{codigo}', requirements: ['codigo' => '[\w-]{43}'])]
final class ConviteController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly Acesso $acesso)
    {
    }

    /** A prévia do WhatsApp também abre esta página, por isso ela sozinha não gasta o convite. */
    #[Route('', name: 'convite', methods: ['GET'])]
    public function ver(string $codigo, #[CurrentUser] ?Conta $conta): Response
    {
        $pessoa = $this->em->getRepository(Pessoa::class)->findOneBy(['convite' => $codigo]);
        if (!$pessoa) {
            return $this->render('convite.html.twig', ['pessoa' => null], new Response(status: Response::HTTP_NOT_FOUND));
        }
        $atual = $this->acesso->pessoa($pessoa->calendario, $conta);
        $dono = $conta && Papel::Dono === $this->acesso->papel($pessoa->calendario, $conta);
        // Quem é dono costuma abrir o link para testar: aí a página pergunta antes
        if ($conta && !$atual && !$dono) {
            return $this->aceitar($pessoa, $conta);
        }

        return $this->render('convite.html.twig', ['pessoa' => $pessoa, 'atual' => $atual, 'codigo' => $codigo]);
    }

    /** Pede a entrada e volta para o convite. */
    #[Route('/entrar', name: 'convite_entrar', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function entrar(string $codigo): Response
    {
        return $this->redirectToRoute('convite', ['codigo' => $codigo]);
    }

    #[Route('', name: 'convite_confirmar', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    #[IsCsrfTokenValid('app')]
    public function confirmar(string $codigo, #[CurrentUser] Conta $conta): Response
    {
        $pessoa = $this->em->getRepository(Pessoa::class)->findOneBy(['convite' => $codigo]);
        if (!$pessoa || $this->acesso->pessoa($pessoa->calendario, $conta)) {
            return $this->redirectToRoute('convite', ['codigo' => $codigo]);
        }

        return $this->aceitar($pessoa, $conta);
    }

    private function aceitar(Pessoa $pessoa, Conta $conta): Response
    {
        $calendario = $pessoa->calendario;
        $participante = $this->em->getRepository(Participante::class)->findOneBy(['calendario' => $calendario, 'conta' => $conta]) ?? new Participante($calendario, $conta);
        if ($pessoa->conviteDeDono()) {
            $participante->papel = Papel::Dono;
        }
        $pessoa->ligar($conta);
        $this->em->persist($participante);
        $this->em->flush();
        $this->addFlash('aviso', "Olá, $pessoa->nome! Abra a sua festa no calendário para montar a lista de desejos.");

        return $this->redirectToRoute('calendario', ['convite' => $calendario->convite()]);
    }
}
