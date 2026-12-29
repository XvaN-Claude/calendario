<?php

namespace App\Servico;

use App\Entity\CodigoDeEntrada;
use App\Entity\Conta;
use App\Entity\Liberado;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

/** Entrada por código e quem pode criar calendário (R01, R30, R31). */
final class Entrada
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MailerInterface $mailer,
        private readonly bool $criacaoAberta,
        private readonly string $remetente,
        private readonly string $mailerDsn,
    ) {
    }

    public function enviaEmail(): bool
    {
        return '' !== $this->remetente && !str_starts_with($this->mailerDsn, 'null:');
    }

    public function novoCodigo(string $email): string
    {
        $registro = $this->em->find(CodigoDeEntrada::class, Conta::normalizar($email)) ?? new CodigoDeEntrada($email);
        $codigo = $registro->sortear();
        $this->em->persist($registro);
        $this->em->flush();

        return $codigo;
    }

    public function enviar(string $email, string $codigo): void
    {
        $this->mailer->send((new Email())
            ->from($this->remetente)
            ->to($email)
            ->subject("$codigo é o seu código de entrada")
            ->text("Seu código para entrar no Calendário de aniversários é $codigo.\n\nEle vale por 15 minutos e só uma vez. Se você não pediu, ignore este e-mail."));
    }

    /** Confere o código e devolve a conta, criando na primeira vez. */
    public function conferir(string $email, string $codigo): ?Conta
    {
        $email = Conta::normalizar($email);
        $registro = $this->em->find(CodigoDeEntrada::class, $email);
        if (!$registro) {
            return null;
        }
        if (!$registro->confere(preg_replace('/\D/', '', $codigo))) {
            $this->em->flush();

            return null;
        }
        $this->em->remove($registro);

        return $this->conta($email);
    }

    /** A conta do e-mail já confirmado, criada na primeira vez. Código e Google levam à mesma (R30). */
    public function conta(string $email): Conta
    {
        $email = Conta::normalizar($email);
        $conta = $this->em->getRepository(Conta::class)->findOneBy(['email' => $email]);
        if (!$conta) {
            $this->em->persist($conta = new Conta($email));
        }
        $this->em->flush();

        return $conta;
    }

    public function podeCriar(Conta $conta): bool
    {
        return $this->criacaoAberta || null !== $this->em->getRepository(Liberado::class)->findOneBy(['email' => $conta->email]);
    }
}
