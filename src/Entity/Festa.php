<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/** Data comemorada todo ano, de uma ou duas pessoas do mesmo calendário (R09, R11). */
#[ORM\Entity]
#[ORM\Index(columns: ['mes', 'dia'])]
class Festa
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public readonly Uuid $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public readonly Calendario $calendario;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public readonly Pessoa $pessoa;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    public readonly ?Pessoa $par;

    #[ORM\Column(type: Types::SMALLINT)]
    public readonly int $dia;

    #[ORM\Column(type: Types::SMALLINT)]
    public readonly int $mes;

    /** Opcional: sem o ano, a idade não aparece (R11). */
    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    public readonly ?int $ano;

    #[ORM\Column(length: 20)]
    public readonly TipoFesta $tipo;

    /** Nome livre, só para o tipo "outra", como "tempo de casa". */
    #[ORM\Column(length: 60, nullable: true)]
    public readonly ?string $titulo;

    public function __construct(Pessoa $pessoa, int $dia, int $mes, ?int $ano = null, TipoFesta $tipo = TipoFesta::Aniversario, ?Pessoa $par = null, ?string $titulo = null)
    {
        // Sem ano, 29 de fevereiro é aceito: 2000 é bissexto
        if (!checkdate($mes, $dia, $ano ?? 2000)) {
            throw new \DomainException('Essa data não existe.');
        }
        if ($par && ($par === $pessoa || $par->calendario !== $pessoa->calendario)) {
            throw new \DomainException('A festa precisa ser de duas pessoas diferentes do mesmo calendário.');
        }
        if (TipoFesta::Outra === $tipo && !trim((string) $titulo)) {
            throw new \DomainException('Dê um nome para essa data.');
        }
        $this->id = Uuid::v7();
        $this->calendario = $pessoa->calendario;
        $this->pessoa = $pessoa;
        $this->par = $par;
        $this->dia = $dia;
        $this->mes = $mes;
        $this->ano = $ano;
        $this->tipo = $tipo;
        $this->titulo = TipoFesta::Outra === $tipo ? trim($titulo) : null;
    }
}
