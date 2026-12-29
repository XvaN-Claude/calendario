<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/** Alguém do grupo. Não precisa ter conta nem festa com data (R10). */
#[ORM\Entity]
class Pessoa
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public readonly Uuid $id;

    /** Nome do arquivo na pasta privada de fotos; sem foto, aparecem as iniciais (R08). */
    #[ORM\Column(length: 80, nullable: true)]
    public ?string $foto = null;

    #[ORM\Column]
    public bool $destaque = false;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly Calendario $calendario,
        #[ORM\Column(length: 120)]
        public string $nome,
    ) {
        $this->id = Uuid::v7();
    }
}
