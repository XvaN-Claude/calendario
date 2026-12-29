<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/** Data comemorada todo ano (R09, R11, R41, R47, R48). */
#[ORM\Entity]
#[ORM\Index(columns: ['mes', 'dia'])]
class Festa
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public Uuid $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public readonly Calendario $calendario;

    /** @var Collection<int, Envolvido> */
    #[ORM\OneToMany(targetEntity: Envolvido::class, mappedBy: 'festa', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $envolvidos;

    #[ORM\Column(length: 20)]
    private TipoFesta $tipo;

    /** Sem título, a página escreve um, como "Aniversário de Fulano". */
    #[ORM\Column(length: 80, nullable: true)]
    private ?string $titulo;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $dia;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $mes;

    /** Com o ano, a página conta os anos; sem ele, nenhuma idade aparece. */
    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    private ?int $ano;

    /** Depois do fim, a festa para de aparecer; o passado fica. */
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $fim;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    public readonly \DateTimeImmutable $cadastradaEm;

    /** Escondida por um envolvido: só donos e envolvidos continuam vendo (R43). */
    #[ORM\Column(options: ['default' => false])]
    public bool $escondida = false;

    /**
     * @param list<Pessoa> $festejados
     * @param list<Pessoa> $ajudantes
     */
    public function __construct(Calendario $calendario, array $festejados, int $dia, int $mes, ?int $ano = null, TipoFesta $tipo = TipoFesta::Aniversario, ?string $titulo = null, ?\DateTimeImmutable $fim = null, array $ajudantes = [])
    {
        $this->id = Uuid::v7();
        $this->calendario = $calendario;
        $this->cadastradaEm = new \DateTimeImmutable('today');
        $this->envolvidos = new ArrayCollection();
        $this->mudar($festejados, $dia, $mes, $ano, $tipo, $titulo, $fim, $ajudantes);
    }

    /**
     * @param list<Pessoa> $festejados
     * @param list<Pessoa> $ajudantes
     */
    public function mudar(array $festejados, int $dia, int $mes, ?int $ano, TipoFesta $tipo, ?string $titulo, ?\DateTimeImmutable $fim, array $ajudantes = []): void
    {
        $titulo = trim((string) $titulo) ?: null;
        // Sem ano, 29 de fevereiro é aceito: 2000 é bissexto
        if (!checkdate($mes, $dia, $ano ?? 2000)) {
            throw new \DomainException('Essa data não existe. Confira o dia, o mês e o ano.');
        }
        if (null !== $ano && ($ano < 1800 || $ano > (int) date('Y') + 1)) {
            throw new \DomainException('Confira o ano: use quatro números, como 1980.');
        }
        if ($fim && $ano && $fim < new \DateTimeImmutable("$ano-$mes-$dia")) {
            throw new \DomainException('O fim precisa ser depois do início.');
        }
        if (!$festejados) {
            throw new \DomainException('Escolha de quem é a festa.');
        }
        if (TipoFesta::Outra === $tipo && !$titulo) {
            throw new \DomainException('Dê um nome para essa festa.');
        }
        foreach ([...$festejados, ...$ajudantes] as $p) {
            if ($p->calendario !== $this->calendario) {
                throw new \DomainException('Essa pessoa é de outro calendário.');
            }
        }
        [$this->dia, $this->mes, $this->ano, $this->tipo, $this->titulo, $this->fim] = [$dia, $mes, $ano, $tipo, $titulo, $fim];

        $papeis = [];
        foreach ($ajudantes as $p) {
            $papeis[(string) $p->id] = [$p, false];
        }
        foreach ($festejados as $p) {
            $papeis[(string) $p->id] = [$p, true];
        }
        foreach ($this->envolvidos->toArray() as $e) {
            $k = (string) $e->pessoa->id;
            if (isset($papeis[$k])) {
                $e->festejado = $papeis[$k][1];
                unset($papeis[$k]);
            } else {
                $this->envolvidos->removeElement($e);
            }
        }
        foreach ($papeis as [$p, $festejado]) {
            $this->envolvidos->add(new Envolvido($this, $p, $festejado));
        }
    }

    public function tipo(): TipoFesta
    {
        return $this->tipo;
    }

    public function titulo(): ?string
    {
        return $this->titulo;
    }

    public function dia(): int
    {
        return $this->dia;
    }

    public function mes(): int
    {
        return $this->mes;
    }

    public function ano(): ?int
    {
        return $this->ano;
    }

    public function fim(): ?\DateTimeImmutable
    {
        return $this->fim;
    }

    /** @return list<Pessoa> */
    public function festejados(): array
    {
        return $this->pessoas(true);
    }

    /** @return list<Pessoa> */
    public function ajudantes(): array
    {
        return $this->pessoas(false);
    }

    public function envolve(?Pessoa $pessoa): bool
    {
        return $pessoa && $this->envolvidos->exists(fn (int $k, Envolvido $e) => $e->pessoa === $pessoa);
    }

    /** Título escolhido, ou um que a página escreve (R41). */
    public function nome(): string
    {
        $nomes = array_map(fn (Pessoa $p) => $p->nome, $this->festejados());
        $ultimo = array_pop($nomes);

        return $this->titulo ?? (TipoFesta::Casamento === $this->tipo ? 'Casamento' : 'Aniversário').' de '.($nomes ? implode(', ', $nomes).' e ' : '').$ultimo;
    }

    /** Primeiro ano em que a festa aparece (R48). */
    public function desde(): int
    {
        return $this->ano ?? (int) $this->cadastradaEm->format('Y');
    }

    /** @return list<Pessoa> */
    private function pessoas(bool $festejado): array
    {
        return array_values(array_map(fn (Envolvido $e) => $e->pessoa, array_filter($this->envolvidos->toArray(), fn (Envolvido $e) => $e->festejado === $festejado)));
    }
}
