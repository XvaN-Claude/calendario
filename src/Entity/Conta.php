<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/** Quem entra no produto. Do Google, só nome e e-mail (R30). */
#[ORM\Entity]
class Conta
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public readonly Uuid $id;

    #[ORM\Column(length: 254, unique: true)]
    public readonly string $email;

    #[ORM\Column]
    public bool $usaGoogle = false;

    #[ORM\Column]
    public readonly \DateTimeImmutable $criadaEm;

    public function __construct(
        string $email,
        #[ORM\Column(length: 120)]
        public string $nome,
    ) {
        $this->id = Uuid::v7();
        $this->email = mb_strtolower(trim($email));
        $this->criadaEm = new \DateTimeImmutable();
    }
}
