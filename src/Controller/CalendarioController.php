<?php

namespace App\Controller;

use App\Entity\Calendario;
use App\Entity\Conta;
use App\Entity\Desejo;
use App\Entity\Favorito;
use App\Entity\Festa;
use App\Entity\Foto;
use App\Entity\MensagemDoMes;
use App\Entity\Papel;
use App\Entity\Participante;
use App\Entity\Pessoa;
use App\Entity\Presente;
use App\Entity\TipoFesta;
use App\Servico\Acesso;
use App\Servico\Fotos;
use App\Servico\LinkDaLoja;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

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
        $eu = $this->acesso->pessoa($calendario, $conta);
        $dono = $conta && Papel::Dono === $this->acesso->papel($calendario, $conta);
        $comAniversario = [];
        foreach ($festas as $f) {
            foreach (TipoFesta::Aniversario === $f->tipo() ? $f->festejados() : [] as $p) {
                $comAniversario[(string) $p->id] = true;
            }
        }
        // Festa escondida nem sai do servidor para quem não pode ver (R43)
        $festas = array_values(array_filter($festas, fn (Festa $f) => !$f->escondida || $dono || $f->envolve($eu)));
        $desejos = [];
        foreach ($this->em->createQuery('SELECT d FROM '.Desejo::class.' d JOIN d.festa f WHERE f.calendario = :c ORDER BY d.id')->setParameter('c', $calendario->id, 'uuid')->getResult() as $d) {
            $desejos[(string) $d->festa->id][] = $d;
        }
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
                'escondida' => $f->escondida ?: null,
                'envolvido' => $f->envolve($eu) ?: null,
                'desejos' => array_map(fn (Desejo $d) => $this->desejo($d, $convite, $eu, $conta), $desejos[(string) $f->id] ?? []),
            ], fn ($v) => null !== $v), $festas),
            'semdata' => array_values(array_filter(array_map(fn (Pessoa $p) => (string) $p->id, $pessoas), fn (string $p) => !isset($comAniversario[$p]))),
            'eu' => $eu ? (string) $eu->id : null,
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

    /** Um envolvido escreve ou muda um desejo (R40, R46). */
    #[Route('/festa/{festa}/desejo', name: 'desejo', methods: ['POST'])]
    public function escreverDesejo(string $convite, string $festa, Request $request, Fotos $fotos, #[CurrentUser] ?Conta $conta): JsonResponse
    {
        $this->exigir($request, $conta);
        $calendario = $this->acesso->peloLink($convite);
        $f = $this->acesso->comoEnvolvido($festa, $calendario, $conta);
        $r = $request->request;
        try {
            $preco = $this->centavos($r->getString('preco'));
            if ($id = $r->getString('id')) {
                $d = Uuid::isValid($id) ? $this->em->getRepository(Desejo::class)->findOneBy(['id' => Uuid::fromString($id), 'festa' => $f]) : null;
                $d ?? throw $this->createNotFoundException();
                $d->mudar($r->getString('nome'), $r->getString('link'), $preco);
            } else {
                if ($this->em->getRepository(Desejo::class)->count(['festa' => $f]) >= 50) {
                    throw new \DomainException('A lista já tem 50 desejos. Apague algum para colocar outro.');
                }
                $this->em->persist($d = new Desejo($f, $r->getString('nome'), $r->getString('link'), $preco));
            }
            if ($arquivo = $request->files->get('foto')) {
                $this->em->persist($d->foto = $fotos->receber($calendario, $arquivo));
            } elseif ($r->getBoolean('sem_foto')) {
                $d->foto = null;
            }
        } catch (\DomainException $e) {
            return $this->json(['erro' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->em->flush();
        $fotos->limpar($calendario);

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/desejo/{desejo}/apagar', name: 'desejo_apagar', methods: ['POST'])]
    public function apagarDesejo(string $convite, string $desejo, Request $request, Fotos $fotos, #[CurrentUser] ?Conta $conta): JsonResponse
    {
        $this->exigir($request, $conta);
        $calendario = $this->acesso->peloLink($convite);
        $d = $this->acharDesejo($desejo, $calendario);
        $this->acesso->comoEnvolvido((string) $d->festa->id, $calendario, $conta);
        $this->em->remove($d);
        $this->em->flush();
        $fotos->limpar($calendario);

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    /** Lê nome, foto e preço da página da loja, para a pessoa conferir antes de salvar (R46). */
    #[Route('/festa/{festa}/loja', name: 'loja', methods: ['POST'])]
    public function loja(string $convite, string $festa, Request $request, LinkDaLoja $loja, RateLimiterFactoryInterface $porContaLimiter, #[CurrentUser] ?Conta $conta): JsonResponse
    {
        $this->exigir($request, $conta);
        $this->acesso->comoEnvolvido($festa, $this->acesso->peloLink($convite), $conta);
        if (!$porContaLimiter->create((string) $conta->id)->consume()->isAccepted()) {
            return $this->json(['erro' => 'Foram muitas buscas seguidas. Preencha à mão, ou tente daqui a pouco.'], Response::HTTP_TOO_MANY_REQUESTS);
        }
        try {
            return $this->json($loja->abrir($request->request->getString('link')));
        } catch (\DomainException $e) {
            return $this->json(['erro' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /** Marca ou desmarca "comprado". Envolvidos e desconhecidos recebem "não encontrado" (R45). */
    #[Route('/desejo/{desejo}/comprado', name: 'comprado', methods: ['POST'])]
    public function comprado(string $convite, string $desejo, Request $request, #[CurrentUser] ?Conta $conta): JsonResponse
    {
        $this->exigir($request, $conta);
        $calendario = $this->acesso->peloLink($convite);
        $d = $this->acharDesejo($desejo, $calendario);
        $eu = $this->acesso->pessoa($calendario, $conta);
        if (!$eu || $d->festa->envolve($eu) || $d->festa->escondida) {
            throw $this->createNotFoundException();
        }
        // Tudo em um comando só: dois amigos marcando juntos não passam um por cima do outro
        $mudou = $this->em->getConnection()->executeStatement($request->request->getBoolean('sim')
            ? 'UPDATE desejo SET comprador_id = :eu WHERE id = :d AND comprador_id IS NULL'
            : 'UPDATE desejo SET comprador_id = NULL WHERE id = :d AND comprador_id = :eu', ['eu' => $conta->id->toRfc4122(), 'd' => $d->id->toRfc4122()]);

        return $mudou ? $this->json(null, Response::HTTP_NO_CONTENT) : $this->json(['erro' => 'Outra pessoa acabou de marcar esse presente.'], Response::HTTP_CONFLICT);
    }

    /** Um envolvido esconde a festa, ou mostra de novo (R43). */
    #[Route('/festa/{festa}/esconder', name: 'esconder', methods: ['POST'])]
    public function esconder(string $convite, string $festa, Request $request, #[CurrentUser] ?Conta $conta): JsonResponse
    {
        $this->exigir($request, $conta);
        $f = $this->acesso->comoEnvolvido($festa, $this->acesso->peloLink($convite), $conta);
        $f->escondida = $request->request->getBoolean('sim');
        $this->em->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function acharDesejo(string $id, Calendario $calendario): Desejo
    {
        $d = Uuid::isValid($id) ? $this->em->find(Desejo::class, Uuid::fromString($id)) : null;

        return $d && $d->festa->calendario === $calendario ? $d : throw $this->createNotFoundException();
    }

    /** "1.234,56", "1234.56" ou "120" em centavos. */
    private function centavos(string $texto): ?int
    {
        $t = preg_replace('/[^\d.,]/', '', $texto);
        if ('' === $t) {
            return null;
        }
        if (preg_match('/^(.*)[.,](\d{2})$/', $t, $m)) {
            [$inteiro, $resto] = [$m[1], $m[2]];
        } else {
            [$inteiro, $resto] = [$t, '00'];
        }
        $inteiro = preg_replace('/\D/', '', $inteiro);
        if (\strlen($inteiro) > 7) {
            throw new \DomainException('Confira o preço.');
        }

        return (int) ($inteiro.$resto);
    }

    /** Guarda na conta as ideias de presente e os favoritos, que só a própria pessoa lê (R22, R49). */
    #[Route('/marcas', name: 'marcas', methods: ['POST'])]
    public function guardar(string $convite, Request $request, #[CurrentUser] ?Conta $conta): JsonResponse
    {
        $this->exigir($request, $conta);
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

    private function desejo(Desejo $d, string $convite, ?Pessoa $eu, ?Conta $conta): array
    {
        $dados = array_filter([
            'id' => (string) $d->id,
            'nome' => $d->nome(),
            'link' => $d->link(),
            'preco' => $d->preco(),
            'precoEm' => $d->precoEm()?->format('Y-m-d'),
            'foto' => $d->foto ? $this->generateUrl('foto', ['convite' => $convite, 'id' => $d->foto->id]) : null,
        ], fn ($v) => null !== $v);

        // A marca só vai para quem o calendário conhece e que não é envolvido na festa (R45)
        return $eu && !$d->festa->envolve($eu) ? $dados + ['comprado' => null !== $d->comprador, 'fuiEu' => $d->comprador === $conta] : $dados;
    }

    private function dia(?string $texto): ?\DateTimeImmutable
    {
        return $texto ? (\DateTimeImmutable::createFromFormat('!Y-m-d', $texto) ?: throw new BadRequestHttpException()) : null;
    }

    /** Só a própria página, com alguém logado, grava alguma coisa. */
    private function exigir(Request $request, ?Conta $conta): void
    {
        if (!$conta || $request->headers->get('Origin') !== $request->getSchemeAndHttpHost()) {
            throw new AccessDeniedHttpException();
        }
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
