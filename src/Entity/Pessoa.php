<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/** Alguém do grupo. Não precisa ter conta nem festa com data (R10, R42). */
#[ORM\Entity]
#[ORM\UniqueConstraint(columns: ['calendario_id', 'conta_id'])]
class Pessoa
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public Uuid $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Foto $foto = null;

    #[ORM\Column]
    public bool $destaque = false;

    /** Conta ligada pelo convite pessoal: uma por calendário (R39, R42). */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Conta $conta = null;

    #[ORM\Column(length: 43, nullable: true, unique: true)]
    private ?string $convite = null;

    /** O convite também dá a permissão de dono (R34). */
    #[ORM\Column(options: ['default' => false])]
    private bool $conviteDeDono = false;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly Calendario $calendario,
        #[ORM\Column(length: 120)]
        public string $nome,
    ) {
        $this->id = Uuid::v7();
    }

    public function conta(): ?Conta
    {
        return $this->conta;
    }

    public function convite(): ?string
    {
        return $this->convite;
    }

    public function conviteDeDono(): bool
    {
        return $this->conviteDeDono;
    }

    public function convidar(bool $comoDono): void
    {
        if ($this->conta) {
            throw new \DomainException("$this->nome já entrou com a própria conta.");
        }
        $this->convite = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $this->conviteDeDono = $comoDono;
    }

    /** O convite vale uma vez: ligou, acabou. */
    public function ligar(Conta $conta): void
    {
        $this->conta = $conta;
        $this->cancelarConvite();
    }

    public function desligar(): void
    {
        $this->conta = null;
    }

    public function cancelarConvite(): void
    {
        $this->convite = null;
        $this->conviteDeDono = false;
    }
}
