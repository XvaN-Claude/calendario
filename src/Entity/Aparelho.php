<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/** Aparelho que pediu avisos de um calendário (R25). A conta é opcional. */
#[ORM\Entity]
#[ORM\UniqueConstraint(columns: ['calendario_id', 'endereco'])]
class Aparelho
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public readonly Uuid $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    public ?Conta $conta = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly Calendario $calendario,
        #[ORM\Column(length: 700)]
        public readonly string $endereco,
        #[ORM\Column(length: 100)]
        public readonly string $chave,
        #[ORM\Column(length: 40)]
        public readonly string $segredo,
    ) {
        $this->id = Uuid::v7();
    }
}
