<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/** Quem faz parte da festa: o festejado, ou alguém que ajuda (R41). */
#[ORM\Entity]
#[ORM\UniqueConstraint(columns: ['festa_id', 'pessoa_id'])]
class Envolvido
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public readonly Uuid $id;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'envolvidos')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly Festa $festa,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly Pessoa $pessoa,
        #[ORM\Column]
        public bool $festejado,
    ) {
        $this->id = Uuid::v7();
    }
}
