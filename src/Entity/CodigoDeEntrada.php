<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Código que chega por e-mail. Guarda só o embaralhado, vale pouco tempo e uma vez. */
#[ORM\Entity]
class CodigoDeEntrada
{
    public const VALIDADE = '+15 minutes';
    public const TENTATIVAS = 5;

    #[ORM\Id]
    #[ORM\Column(length: 254)]
    public readonly string $email;

    #[ORM\Column(length: 255)]
    private string $resumo;

    #[ORM\Column]
    private \DateTimeImmutable $venceEm;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $erros = 0;

    public function __construct(string $email)
    {
        $this->email = Conta::normalizar($email);
    }

    public function sortear(): string
    {
        $codigo = str_pad((string) random_int(0, 999999), 6, '0', \STR_PAD_LEFT);
        $this->resumo = password_hash($codigo, \PASSWORD_DEFAULT);
        $this->venceEm = new \DateTimeImmutable(self::VALIDADE);
        $this->erros = 0;

        return $codigo;
    }

    public function confere(string $codigo): bool
    {
        if ($this->erros >= self::TENTATIVAS || $this->venceEm < new \DateTimeImmutable()) {
            return false;
        }
        if (password_verify($codigo, $this->resumo)) {
            return true;
        }
        ++$this->erros;

        return false;
    }
}
