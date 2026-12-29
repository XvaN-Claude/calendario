<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/** O que os festejados gostariam de ganhar (R40, R46). */
#[ORM\Entity]
class Desejo
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public Uuid $id;

    #[ORM\Column(length: 160)]
    private string $nome;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $link = null;

    /** Em centavos, para não errar na conta. */
    #[ORM\Column(nullable: true)]
    private ?int $preco = null;

    /** Dia em que o preço foi visto: a loja pode mudar depois. */
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $precoEm = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Foto $foto = null;

    /** Quem marcou como comprado. Nunca é mostrado, nem aos envolvidos nem ao grupo (R45). */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Conta $comprador = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public readonly Festa $festa,
        string $nome,
        ?string $link = null,
        ?int $preco = null,
    ) {
        $this->id = Uuid::v7();
        $this->mudar($nome, $link, $preco);
    }

    public function mudar(string $nome, ?string $link, ?int $preco): void
    {
        $nome = mb_substr(trim($nome), 0, 160) ?: throw new \DomainException('Escreva o que você quer ganhar.');
        $link = trim((string) $link) ?: null;
        if ($link && (!preg_match('#^https?://#i', $link) || !filter_var($link, \FILTER_VALIDATE_URL) || \strlen($link) > 2000)) {
            throw new \DomainException('Esse link não parece certo. Copie o endereço inteiro da página do produto.');
        }
        if (null !== $preco && ($preco < 0 || $preco > 1_000_000_000)) {
            throw new \DomainException('Confira o preço.');
        }
        if ($preco !== $this->preco) {
            $this->precoEm = null === $preco ? null : new \DateTimeImmutable('today');
        }
        [$this->nome, $this->link, $this->preco] = [$nome, $link, $preco];
    }

    public function nome(): string
    {
        return $this->nome;
    }

    public function link(): ?string
    {
        return $this->link;
    }

    public function preco(): ?int
    {
        return $this->preco;
    }

    public function precoEm(): ?\DateTimeImmutable
    {
        return $this->precoEm;
    }
}
