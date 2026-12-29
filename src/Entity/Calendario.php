<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
class Calendario
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public readonly Uuid $id;

    #[ORM\Column(length: 40)]
    public string $tema = 'padrao';

    #[ORM\Column(length: 64)]
    public string $fuso = 'America/Sao_Paulo';

    /** Código secreto do link; trocar invalida o anterior (R05). */
    #[ORM\Column(length: 43, unique: true)]
    private string $convite;

    /** @var list<string> datas comemorativas ligadas pelo dono (R12) */
    #[ORM\Column(type: Types::JSON)]
    public array $comemorativas = [];

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly Conta $dono,
        #[ORM\Column(length: 120)]
        public string $nome,
        #[ORM\Column(length: 20)]
        public TipoCalendario $tipo,
    ) {
        $this->id = Uuid::v7();
        $this->trocarConvite();
    }

    public function convite(): string
    {
        return $this->convite;
    }

    public function trocarConvite(): void
    {
        $this->convite = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }
}
