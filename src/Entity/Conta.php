<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;

/** Quem entra no produto. Do Google, só nome e e-mail (R30). */
#[ORM\Entity]
class Conta implements UserInterface
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    public readonly Uuid $id;

    #[ORM\Column(length: 254, unique: true)]
    public readonly string $email;

    #[ORM\Column]
    public readonly \DateTimeImmutable $criadaEm;

    public function __construct(string $email)
    {
        $this->id = Uuid::v7();
        $this->email = self::normalizar($email);
        $this->criadaEm = new \DateTimeImmutable();
    }

    /** O mesmo e-mail é sempre a mesma conta, com ou sem maiúsculas. */
    public static function normalizar(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        return ['ROLE_USER'];
    }

    public function eraseCredentials(): void
    {
    }
}
