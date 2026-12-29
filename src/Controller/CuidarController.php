<?php

namespace App\Controller;

use App\Entity\Calendario;
use App\Entity\Conta;
use App\Entity\Festa;
use App\Entity\Papel;
use App\Entity\Participante;
use App\Entity\Pessoa;
use App\Entity\TipoCalendario;
use App\Entity\TipoFesta;
use App\Servico\Acesso;
use App\Servico\Fotos;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

/** Onde o dono cuida do calendário. Toda ação passa por Acesso::comoDono (R04, R07). */
#[Route('/cuidar/{id}')]
final class CuidarController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly Acesso $acesso, private readonly Fotos $fotos)
    {
    }

    #[Route('', name: 'cuidar', methods: ['GET'])]
    public function ver(string $id, #[CurrentUser] Conta $conta): Response
    {
        $calendario = $this->acesso->comoDono($id, $conta);

        return $this->render('cuidar.html.twig', [
            'calendario' => $calendario,
            'criador' => $calendario->criador === $conta,
            'pessoas' => $this->em->getRepository(Pessoa::class)->findBy(['calendario' => $calendario], ['nome' => 'ASC']),
            'festas' => $this->em->getRepository(Festa::class)->findBy(['calendario' => $calendario], ['mes' => 'ASC', 'dia' => 'ASC']),
            'tipos' => TipoCalendario::cases(),
        ]);
    }

    #[Route('/pessoa/{pessoa}', name: 'pessoa', defaults: ['pessoa' => null], methods: ['POST'])]
    #[IsCsrfTokenValid('app')]
    public function pessoa(string $id, ?string $pessoa, Request $request, #[CurrentUser] Conta $conta): Response
    {
        $calendario = $this->acesso->comoDono($id, $conta);
        $r = $request->request;

        return $this->fazer($calendario, function () use ($calendario, $pessoa, $request, $r) {
            $nome = mb_substr(trim($r->getString('nome')), 0, 120) ?: throw new \DomainException('Escreva o nome da pessoa.');
            if ($pessoa) {
                $p = $this->acesso->item(Pessoa::class, $pessoa, $calendario);
                $p->nome = $nome;
                $p->destaque = $r->getBoolean('destaque');
            } else {
                $this->em->persist($p = new Pessoa($calendario, $nome));
                // Uma ação só: a pessoa e o aniversário (princípio "Poucos passos")
                if ((int) $r->getString('dia') || (int) $r->getString('mes')) {
                    $this->em->persist(new Festa($calendario, [$p], (int) $r->getString('dia'), (int) $r->getString('mes'), (int) $r->getString('ano') ?: null));
                }
            }
            $antiga = $p->foto;
            if ($arquivo = $request->files->get('foto')) {
                $this->em->persist($p->foto = $this->fotos->receber($calendario, $arquivo));
            } elseif ($r->getBoolean('sem_foto')) {
                $p->foto = null;
            }
            if ($antiga && $antiga !== $p->foto) {
                $this->em->remove($antiga);
            }

            return $pessoa ? "$nome: mudança guardada." : "$nome já está no calendário.";
        }, '#pessoas');
    }

    #[Route('/pessoa/{pessoa}/apagar', name: 'pessoa_apagar', methods: ['POST'])]
    #[IsCsrfTokenValid('app')]
    public function apagarPessoa(string $id, string $pessoa, #[CurrentUser] Conta $conta): Response
    {
        $calendario = $this->acesso->comoDono($id, $conta);
        $p = $this->acesso->item(Pessoa::class, $pessoa, $calendario);

        return $this->fazer($calendario, function () use ($calendario, $p) {
            // A festa que era só dela vai junto
            foreach ($this->em->getRepository(Festa::class)->findBy(['calendario' => $calendario]) as $f) {
                if ($f->festejados() === [$p]) {
                    $this->em->remove($f);
                }
            }
            $p->foto && $this->em->remove($p->foto);
            $this->em->remove($p);

            return "$p->nome saiu do calendário, com a foto e o aniversário.";
        }, '#pessoas');
    }

    #[Route('/festa/{festa}', name: 'festa', defaults: ['festa' => null], methods: ['POST'])]
    #[IsCsrfTokenValid('app')]
    public function festa(string $id, ?string $festa, Request $request, #[CurrentUser] Conta $conta): Response
    {
        $calendario = $this->acesso->comoDono($id, $conta);
        $r = $request->request;

        return $this->fazer($calendario, function () use ($calendario, $festa, $r) {
            $pessoas = fn (string $campo) => array_map(fn ($p) => $this->acesso->item(Pessoa::class, (string) $p, $calendario), $r->all($campo));
            $tipo = TipoFesta::tryFrom($r->getString('tipo')) ?? throw new \DomainException('Escolha o tipo da festa.');
            $fim = $r->getString('fim') ? (\DateTimeImmutable::createFromFormat('!Y-m-d', $r->getString('fim')) ?: throw new \DomainException('Confira a data do fim.')) : null;
            $dados = [$pessoas('festejados'), (int) $r->getString('dia'), (int) $r->getString('mes'), (int) $r->getString('ano') ?: null, $tipo, mb_substr($r->getString('titulo'), 0, 80), $fim, $pessoas('ajudantes')];
            if ($festa) {
                $this->acesso->item(Festa::class, $festa, $calendario)->mudar(...$dados);
            } else {
                $this->em->persist(new Festa($calendario, ...$dados));
            }

            return 'Festa guardada.';
        }, '#festas');
    }

    #[Route('/festa/{festa}/apagar', name: 'festa_apagar', methods: ['POST'])]
    #[IsCsrfTokenValid('app')]
    public function apagarFesta(string $id, string $festa, #[CurrentUser] Conta $conta): Response
    {
        $calendario = $this->acesso->comoDono($id, $conta);
        $f = $this->acesso->item(Festa::class, $festa, $calendario);

        return $this->fazer($calendario, function () use ($f) {
            $this->em->remove($f);

            return 'Festa apagada de todos os anos.';
        }, '#festas');
    }

    #[Route('/ajustes', name: 'ajustes', methods: ['POST'])]
    #[IsCsrfTokenValid('app')]
    public function ajustes(string $id, Request $request, #[CurrentUser] Conta $conta): Response
    {
        $calendario = $this->acesso->comoDono($id, $conta);
        $r = $request->request;

        return $this->fazer($calendario, function () use ($calendario, $r) {
            $calendario->nome = mb_substr(trim($r->getString('nome')), 0, 120) ?: throw new \DomainException('O calendário precisa de um nome.');
            $calendario->tipo = TipoCalendario::tryFrom($r->getString('tipo')) ?? $calendario->tipo;
            $calendario->comemorativas = array_values(array_intersect(['maes', 'pais'], $r->all('comemorativas')));

            return 'Ajustes guardados.';
        }, '#ajustes');
    }

    #[Route('/link', name: 'trocar_link', methods: ['POST'])]
    #[IsCsrfTokenValid('app')]
    public function trocarLink(string $id, #[CurrentUser] Conta $conta): Response
    {
        $calendario = $this->acesso->comoDono($id, $conta);

        return $this->fazer($calendario, function () use ($calendario) {
            $calendario->trocarConvite();
            // Quem entrou pelo link antigo também perde o acesso, até receber o novo (R05)
            $this->em->createQuery('DELETE FROM '.Participante::class.' p WHERE p.calendario = :c AND p.papel = :papel')
                ->setParameter('c', $calendario->id, 'uuid')->setParameter('papel', Papel::Participante)->execute();

            return 'Link trocado. O antigo não abre mais: mande o novo para o grupo.';
        }, '#link');
    }

    #[Route('/apagar', name: 'calendario_apagar', methods: ['POST'])]
    #[IsCsrfTokenValid('app')]
    public function apagar(string $id, Request $request, #[CurrentUser] Conta $conta): Response
    {
        $calendario = $this->acesso->comoDono($id, $conta);
        if ($calendario->criador !== $conta) {
            throw $this->createNotFoundException();
        }
        if (!$request->request->getBoolean('certeza')) {
            $this->addFlash('erro', 'Para apagar, marque que você tem certeza.');

            return $this->redirect($this->generateUrl('cuidar', ['id' => $id]).'#ajustes');
        }
        $nome = $calendario->nome;
        $this->em->remove($calendario);
        $this->em->flush();
        $this->addFlash('aviso', "$nome foi apagado, com pessoas, fotos e datas.");

        return $this->redirectToRoute('meus');
    }

    /** Faz a mudança, ou mostra por que não deu, sem gravar nada pela metade. */
    private function fazer(Calendario $calendario, callable $mudanca, string $ancora): Response
    {
        $id = $calendario->id;
        try {
            $recado = $mudanca();
            $this->em->flush();
            $this->addFlash('aviso', $recado);
        } catch (\DomainException $e) {
            $this->addFlash('erro', $e->getMessage());
        }

        return $this->redirect($this->generateUrl('cuidar', ['id' => $id]).$ancora);
    }
}
