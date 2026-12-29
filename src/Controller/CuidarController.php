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
use App\Servico\Copia;
use App\Servico\Fotos;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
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
        $donos = array_map(fn (Participante $p) => $p->conta, $this->em->getRepository(Participante::class)->findBy(['calendario' => $calendario, 'papel' => Papel::Dono]));

        return $this->render('cuidar.html.twig', [
            'eu' => $this->acesso->pessoa($calendario, $conta),
            'donos' => $donos,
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
            if ($arquivo = $request->files->get('foto')) {
                $this->em->persist($p->foto = $this->fotos->receber($calendario, $arquivo));
            } elseif ($r->getBoolean('sem_foto')) {
                $p->foto = null;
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
            // Se ela também cuidava do calendário, deixa de cuidar; quem criou continua
            if ($p->conta() && $p->conta() !== $calendario->criador) {
                $this->tirarDono($calendario, $p->conta());
            }
            $this->em->remove($p);

            return "$p->nome saiu do calendário, com a foto e o aniversário.";
        }, '#pessoas');
    }

    /** Convite pessoal: gera, cancela, liga o próprio dono, desliga e muda a permissão (R34, R39). */
    #[Route('/pessoa/{pessoa}/convite/{acao}', name: 'convite_pessoal', requirements: ['acao' => 'convidar|dono|cancelar|eu|desligar|tirar-dono'], methods: ['POST'], priority: 1)]
    #[IsCsrfTokenValid('app')]
    public function convite(string $id, string $pessoa, string $acao, #[CurrentUser] Conta $conta): Response
    {
        $calendario = $this->acesso->comoDono($id, $conta);
        $p = $this->acesso->item(Pessoa::class, $pessoa, $calendario);
        if ('tirar-dono' === $acao && $calendario->criador !== $conta) {
            throw $this->createNotFoundException();
        }

        return $this->fazer($calendario, function () use ($calendario, $p, $acao, $conta) {
            $dele = $p->conta();
            switch ($acao) {
                case 'convidar':
                case 'dono':
                    $p->convidar('dono' === $acao);

                    return "Convite pronto: mande o link só para $p->nome.";
                case 'cancelar':
                    $p->cancelarConvite();

                    return 'Convite cancelado. O link não abre mais.';
                case 'eu':
                    if ($dele || $this->acesso->pessoa($calendario, $conta)) {
                        throw new \DomainException('Uma conta é uma pessoa só. Desligue a outra primeiro.');
                    }
                    $p->ligar($conta);

                    return "Pronto: no calendário, você é $p->nome.";
                case 'desligar':
                    // Desligar outro dono tiraria a permissão dele, e isso é só de quem criou
                    if ($dele && $dele !== $conta && Papel::Dono === $this->acesso->papel($calendario, $dele)) {
                        if ($calendario->criador !== $conta) {
                            throw new \DomainException('Só quem criou o calendário pode fazer isso com outro dono.');
                        }
                        $this->tirarDono($calendario, $dele);
                    }
                    $p->desligar();

                    return "$p->nome não está mais ligado a uma conta.";
                default:
                    if ($dele === $calendario->criador) {
                        throw new \DomainException('Quem criou o calendário é sempre dono.');
                    }
                    $dele && $this->tirarDono($calendario, $dele);

                    return "$p->nome continua no grupo, e não cuida mais do calendário.";
            }
        }, '#p-'.$p->id);
    }

    private function tirarDono(Calendario $calendario, Conta $conta): void
    {
        $participante = $this->em->getRepository(Participante::class)->findOneBy(['calendario' => $calendario, 'conta' => $conta]);
        if ($participante) {
            $participante->papel = Papel::Participante;
        }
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

    /** Leva o calendário inteiro para um arquivo (R50). */
    #[Route('/copia', name: 'baixar_copia', methods: ['GET'])]
    public function baixar(string $id, Copia $copia, #[CurrentUser] Conta $conta): Response
    {
        $calendario = $this->acesso->comoDono($id, $conta);

        return $this->json($copia->baixar($calendario), headers: [
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', 'calendario-'.date('Y-m-d').'.json'),
            'Cache-Control' => 'private, no-store',
        ]);
    }

    #[Route('/copia', name: 'trazer_copia', methods: ['POST'])]
    #[IsCsrfTokenValid('app')]
    public function trazer(string $id, Request $request, Copia $copia, #[CurrentUser] Conta $conta): Response
    {
        $calendario = $this->acesso->comoDono($id, $conta);

        return $this->fazer($calendario, function () use ($calendario, $request, $copia) {
            $arquivo = $request->files->get('arquivo');
            if (!$arquivo?->isValid()) {
                throw new \DomainException('Escolha o arquivo da cópia. Ele pode ter até 12 MB.');
            }

            return $copia->trazer($calendario, file_get_contents($arquivo->getPathname())).' pessoas entraram no calendário. Confira os nomes e as datas.';
        }, '#pessoas');
    }

    #[Route('/link', name: 'trocar_link', methods: ['POST'])]
    #[IsCsrfTokenValid('app')]
    public function trocarLink(string $id, #[CurrentUser] Conta $conta): Response
    {
        $calendario = $this->acesso->comoDono($id, $conta);

        return $this->fazer($calendario, function () use ($calendario) {
            $calendario->trocarConvite();
            // Quem entrou pelo link antigo também perde o acesso, até receber o novo (R05)
            $this->em->createQuery('DELETE FROM '.Participante::class.' p WHERE p.calendario = :c AND p.papel = :papel
                AND p.conta NOT IN (SELECT IDENTITY(x.conta) FROM '.Pessoa::class.' x WHERE x.calendario = :c AND x.conta IS NOT NULL)')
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
            $this->fotos->limpar($calendario);
            $this->addFlash('aviso', $recado);
        } catch (\DomainException $e) {
            $this->addFlash('erro', $e->getMessage());
        }

        return $this->redirect($this->generateUrl('cuidar', ['id' => $id]).$ancora);
    }
}
