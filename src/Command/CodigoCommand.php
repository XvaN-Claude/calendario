<?php

namespace App\Command;

use App\Servico\Entrada;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:codigo', 'Mostra um código de entrada, para quando o e-mail ainda não está configurado')]
final class CodigoCommand
{
    public function __construct(private readonly Entrada $entrada)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Argument] string $email): int
    {
        $io->success("Código: {$this->entrada->novoCodigo($email)}. Vale por 15 minutos e uma vez só.");

        return Command::SUCCESS;
    }
}
