<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/** O que já foi mandado, para não repetir (R23, R24). */
#[ORM\Entity]
#[ORM\UniqueConstraint(columns: ['festa_id', 'aparelho_id', 'tipo', 'ano'])]
class AvisoEnviado
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public readonly Uuid $id;

    #[ORM\Column]
    public readonly \DateTimeImmutable $enviadoEm;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly Festa $festa,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly Aparelho $aparelho,
        #[ORM\Column(length: 20)]
        public readonly TipoAviso $tipo,
        #[ORM\Column(type: Types::SMALLINT)]
        public readonly int $ano,
    ) {
        $this->id = Uuid::v7();
        $this->enviadoEm = new \DateTimeImmutable();
    }
}
