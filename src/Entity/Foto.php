<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/** Imagem já reduzida e sem dados do celular. Só sai pelo servidor (R27). */
#[ORM\Entity]
class Foto
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public readonly Uuid $id;

    /** @param resource|string $dados */
    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly Calendario $calendario,
        #[ORM\Column(type: Types::BLOB)]
        public $dados,
    ) {
        $this->id = Uuid::v7();
    }
}
