<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/** Ideia e marca "Presente comprado" de uma conta sobre uma pessoa. Só ela vê (R22). */
#[ORM\Entity]
#[ORM\UniqueConstraint(columns: ['conta_id', 'pessoa_id'])]
class Presente
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public readonly Uuid $id;

    #[ORM\Column(type: Types::TEXT)]
    public string $texto = '';

    #[ORM\Column]
    public bool $comprado = false;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly Conta $conta,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly Pessoa $pessoa,
    ) {
        $this->id = Uuid::v7();
    }
}
