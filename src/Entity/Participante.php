<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/** Conta que participa de um calendário. Quem só abre o link não precisa de conta (R05). */
#[ORM\Entity]
#[ORM\UniqueConstraint(columns: ['calendario_id', 'conta_id'])]
class Participante
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public readonly Uuid $id;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly Calendario $calendario,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly Conta $conta,
        #[ORM\Column(length: 20)]
        public Papel $papel = Papel::Participante,
    ) {
        $this->id = Uuid::v7();
    }
}
