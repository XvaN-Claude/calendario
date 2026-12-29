<?php

namespace App\Controller;

use App\Entity\Calendario;
use App\Entity\Conta;
use App\Entity\Favorito;
use App\Entity\Festa;
use App\Entity\Foto;
use App\Entity\MensagemDoMes;
use App\Entity\Papel;
use App\Entity\Participante;
use App\Entity\Pessoa;
use App\Entity\Presente;
use App\Servico\Acesso;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** O calendário visto por quem tem o link (R05). */
#[Route('/c/{convite}', requirements: ['convite' => '[\w-]{43}'])]
final class CalendarioController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly Acesso $acesso)
    {
    }

    #[Route('', name: 'calendario', methods: ['GET'])]
    public function ver(string $convite, #[CurrentUser] ?Conta $conta): Response
    {
        $calendario = $this->acesso->peloLink($convite);
        $papel = null;
        if ($conta && !$papel = $this->acesso->papel($calendario, $conta)) {
            // Quem abre o link já logado passa a ver o calendário em "Meus calendários"
            $this->em->persist(new Participante($calendario, $conta, $papel = Papel::Participante));
            $this->em->flush();
        }

        return $this->render('calendario.html.twig', ['calendario' => $calendario, 'dono' => Papel::Dono === $papel]);
    }

    /** Pede a entrada e volta para o calendário. */
    #[Route('/entrar', name: 'calendario_entrar', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function entrar(string $convite): Response
    {
        return $this->redirectToRoute('calendario', ['convite' => $convite]);
    }

    #[Route('/dados', name: 'calendario_dados', methods: ['GET'])]
    public function dados(string $convite, #[CurrentUser] ?Conta $conta): JsonResponse
    {
        $calendario = $this->acesso->peloLink($convite);
        $pessoas = $this->em->getRepository(Pessoa::class)->findBy(['calendario' => $calendario], ['nome' => 'ASC']);
        $festas = $this->em->createQuery('SELECT f, e, p FROM '.Festa::class.' f JOIN f.envolvidos e JOIN e.pessoa p WHERE f.calendario = :c')->setParameter('c', $calendario->id, 'uuid')->getResult();
        $destaque = array_values(array_filter($pessoas, fn (Pessoa $p) => $p->destaque));

        return $this->json([
            'id' => (string) $calendario->id,
            'nome' => $calendario->nome,
            'tipo' => $calendario->tipo->value,
            'destaque' => $destaque ? ['pessoas' => array_map(fn (Pessoa $p) => (string) $p->id, $destaque)] : null,
            'comemorativas' => $calendario->comemorativas,
            'mensagens' => (object) array_column(array_map(fn (MensagemDoMes $m) => [$m->mes, $m->texto], $this->em->getRepository(MensagemDoMes::class)->findBy(['calendario' => $calendario])), 1, 0),
            'pessoas' => array_map(fn (Pessoa $p) => array_filter([
                'id' => (string) $p->id,
                'nome' => $p->nome,
                'foto' => $p->foto ? $this->generateUrl('foto', ['convite' => $convite, 'id' => $p->foto->id]) : null,
            ]), $pessoas),
            'festas' => array_map(fn (Festa $f) => array_filter([
                'id' => (string) $f->id,
                'tipo' => $f->tipo()->value,
                'titulo' => $f->titulo(),
                'dia' => $f->dia(),
                'mes' => $f->mes(),
                'ano' => $f->ano(),
                'desde' => $f->desde(),
                'fim' => $f->fim()?->format('Y-m-d'),
                'pessoas' => array_map(fn (Pessoa $p) => (string) $p->id, $f->festejados()),
            ], fn ($v) => null !== $v), $festas),
            'marcas' => $conta ? $this->marcas($calendario, $conta) : null,
        ], headers: ['Cache-Control' => 'private, no-store']);
    }

    #[Route('/foto/{id}', name: 'foto', methods: ['GET'])]
    public function foto(string $convite, string $id): Response
    {
        $foto = $this->acesso->item(Foto::class, $id, $this->acesso->peloLink($convite));

        return new Response(\is_resource($foto->dados) ? stream_get_contents($foto->dados) : $foto->dados, headers: [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=604800, immutable',
        ]);
    }

    /** Guarda na conta as ideias de presente e os favoritos, que só a própria pessoa lê (R22, R49). */
    #[Route('/marcas', name: 'marcas', methods: ['POST'])]
    public function guardar(string $convite, Request $request, #[CurrentUser] ?Conta $conta): JsonResponse
    {
        if (!$conta || 'json' !== $request->getContentTypeFormat() || $request->headers->get('Origin') !== $request->getSchemeAndHttpHost()) {
            throw new AccessDeniedHttpException();
        }
        $calendario = $this->acesso->peloLink($convite);
        $dados = $request->getPayload()->all();
        foreach ((array) ($dados['presentes'] ?? []) as $id => $x) {
            $pessoa = $this->acesso->item(Pessoa::class, (string) $id, $calendario);
            $p = $this->em->getRepository(Presente::class)->findOneBy(['conta' => $conta, 'pessoa' => $pessoa]) ?? new Presente($conta, $pessoa);
            $p->texto = mb_substr((string) ($x['texto'] ?? $p->texto), 0, 5000);
            $p->comprado = (bool) ($x['comprado'] ?? $p->comprado);
            $this->em->persist($p);
        }
        foreach ((array) ($dados['favoritos'] ?? []) as $id => $x) {
            $festa = $this->acesso->item(Festa::class, (string) $id, $calendario);
            $f = $this->em->getRepository(Favorito::class)->findOneBy(['conta' => $conta, 'festa' => $festa]);
            if (null === $x) {
                $f && $this->em->remove($f);
                continue;
            }
            $f ??= new Favorito($conta, $festa, $this->dia($x['desde'] ?? null) ?? throw new BadRequestHttpException());
            $f->concluido = $this->dia($x['concluido'] ?? null);
            $this->em->persist($f);
        }
        $this->em->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function dia(?string $texto): ?\DateTimeImmutable
    {
        return $texto ? (\DateTimeImmutable::createFromFormat('!Y-m-d', $texto) ?: throw new BadRequestHttpException()) : null;
    }

    private function marcas(Calendario $calendario, Conta $conta): array
    {
        $busca = fn (string $classe, string $campo) => $this->em->createQuery("SELECT m FROM $classe m JOIN m.$campo x WHERE m.conta = :conta AND x.calendario = :c")
            ->setParameter('conta', $conta->id, 'uuid')->setParameter('c', $calendario->id, 'uuid')->getResult();
        $presentes = $favoritos = [];
        foreach ($busca(Presente::class, 'pessoa') as $p) {
            $presentes[(string) $p->pessoa->id] = ['texto' => $p->texto, 'comprado' => $p->comprado];
        }
        foreach ($busca(Favorito::class, 'festa') as $f) {
            $favoritos[(string) $f->festa->id] = ['desde' => $f->desde->format('Y-m-d'), 'concluido' => $f->concluido?->format('Y-m-d')];
        }

        return ['presentes' => (object) $presentes, 'favoritos' => (object) $favoritos];
    }
}
