<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/** Texto que o dono escreveu para um mês (R20). */
#[ORM\Entity]
#[ORM\UniqueConstraint(columns: ['calendario_id', 'mes'])]
class MensagemDoMes
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public readonly Uuid $id;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly Calendario $calendario,
        #[ORM\Column(type: Types::SMALLINT)]
        public readonly int $mes,
        #[ORM\Column(length: 280)]
        public string $texto,
    ) {
        if ($mes < 1 || $mes > 12) {
            throw new \DomainException('Esse mês não existe.');
        }
        $this->id = Uuid::v7();
    }
}
