<?php

namespace App\Command;

use App\Entity\Conta;
use App\Entity\Liberado;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:liberar', 'Libera um e-mail para criar calendário na fase de teste (R31)')]
final class LiberarCommand
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Argument] string $email, #[Option('Tira a liberação')] bool $remover = false): int
    {
        if (!filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            $io->error('Confira o e-mail.');

            return Command::FAILURE;
        }
        $liberado = $this->em->getRepository(Liberado::class)->findOneBy(['email' => Conta::normalizar($email)]);
        if ($remover) {
            $liberado && $this->em->remove($liberado);
        } elseif (!$liberado) {
            $this->em->persist(new Liberado($email));
        }
        $this->em->flush();
        $io->success($remover ? 'Liberação retirada.' : 'Pronto: esse e-mail já pode criar calendário.');

        return Command::SUCCESS;
    }
}
