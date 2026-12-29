<?php

namespace App\Servico;

use App\Entity\Calendario;
use App\Entity\Festa;
use App\Entity\Foto;
use App\Entity\Pessoa;
use App\Entity\TipoCalendario;
use App\Entity\TipoFesta;
use Doctrine\ORM\EntityManagerInterface;

/** Leva um calendário inteiro para um arquivo e traz de volta, com as fotos (R50). */
final class Copia
{
    private const FORMATO = 'calendario-de-aniversarios-1';

    public function __construct(private readonly EntityManagerInterface $em, private readonly Fotos $fotos)
    {
    }

    public function baixar(Calendario $calendario): array
    {
        $pessoas = $this->em->getRepository(Pessoa::class)->findBy(['calendario' => $calendario], ['nome' => 'ASC']);
        $posicao = fn (array $quem) => array_map(fn (Pessoa $p) => array_search($p, $pessoas, true), $quem);

        return [
            'formato' => self::FORMATO,
            'tipo' => $calendario->tipo->value,
            'comemorativas' => $calendario->comemorativas,
            'pessoas' => array_map(fn (Pessoa $p) => [
                'nome' => $p->nome,
                'destaque' => $p->destaque,
                'foto' => $p->foto ? base64_encode(\is_resource($p->foto->dados) ? stream_get_contents($p->foto->dados, null, 0) : $p->foto->dados) : null,
            ], $pessoas),
            'festas' => array_map(fn (Festa $f) => [
                'tipo' => $f->tipo()->value,
                'titulo' => $f->titulo(),
                'dia' => $f->dia(),
                'mes' => $f->mes(),
                'ano' => $f->ano(),
                'fim' => $f->fim()?->format('Y-m-d'),
                'festejados' => $posicao($f->festejados()),
                'ajudantes' => $posicao($f->ajudantes()),
            ], $this->em->getRepository(Festa::class)->findBy(['calendario' => $calendario], ['mes' => 'ASC', 'dia' => 'ASC'])),
        ];
    }

    /** Só para calendário vazio, para não repetir ninguém. Se algo estiver errado, nada entra. */
    public function trazer(Calendario $calendario, string $json): int
    {
        $x = json_decode($json, true);
        if (!\is_array($x) || self::FORMATO !== ($x['formato'] ?? null) || !\is_array($x['pessoas'] ?? null) || !\is_array($x['festas'] ?? null)) {
            throw new \DomainException('Esse arquivo não é uma cópia de calendário.');
        }
        if ($this->em->getRepository(Pessoa::class)->count(['calendario' => $calendario])) {
            throw new \DomainException('Só dá para trazer um arquivo para um calendário vazio. Crie outro e traga para ele.');
        }
        if (\count($x['pessoas']) > 500 || \count($x['festas']) > 1000) {
            throw new \DomainException('Esse arquivo tem gente demais: o limite é de 500 pessoas.');
        }
        $texto = fn (mixed $v, int $n) => \is_string($v) ? mb_substr(trim($v), 0, $n) : '';
        $novos = $pessoas = [];
        foreach (array_values($x['pessoas']) as $dados) {
            $nome = $texto($dados['nome'] ?? null, 120) ?: throw new \DomainException('Há uma pessoa sem nome no arquivo.');
            $novos[] = $pessoas[] = $p = new Pessoa($calendario, $nome);
            $p->destaque = true === ($dados['destaque'] ?? false);
            if (\is_string($dados['foto'] ?? null)) {
                try {
                    $novos[] = $p->foto = $this->fotos->nova($calendario, (string) base64_decode($dados['foto'], true));
                } catch (\DomainException) {
                    throw new \DomainException("Não deu para ler a foto de $nome.");
                }
            }
        }
        $quem = fn (mixed $lista) => array_map(fn ($i) => (\is_int($i) ? $pessoas[$i] ?? null : null) ?? throw new \DomainException('Uma festa do arquivo é de alguém que não está na lista.'), \is_array($lista) ? array_values($lista) : []);
        foreach ($x['festas'] as $f) {
            $fim = \is_string($f['fim'] ?? null) ? (\DateTimeImmutable::createFromFormat('!Y-m-d', $f['fim']) ?: throw new \DomainException('Há uma data de fim errada no arquivo.')) : null;
            $novos[] = new Festa($calendario, $quem($f['festejados'] ?? null), (int) ($f['dia'] ?? 0), (int) ($f['mes'] ?? 0), \is_int($f['ano'] ?? null) ? $f['ano'] : null, TipoFesta::tryFrom($texto($f['tipo'] ?? null, 20)) ?? throw new \DomainException('Há uma festa de tipo desconhecido no arquivo.'), $texto($f['titulo'] ?? null, 80), $fim, $quem($f['ajudantes'] ?? null));
        }
        $calendario->tipo = TipoCalendario::tryFrom($texto($x['tipo'] ?? null, 20)) ?? $calendario->tipo;
        $calendario->comemorativas = array_values(array_intersect(['maes', 'pais'], (array) ($x['comemorativas'] ?? [])));
        // As fotos entram antes das pessoas que as usam
        foreach ([Foto::class, Pessoa::class, Festa::class] as $classe) {
            foreach ($novos as $n) {
                $n instanceof $classe && $this->em->persist($n);
            }
        }

        return \count($pessoas);
    }
}
