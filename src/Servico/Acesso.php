<?php

namespace App\Servico;

use App\Entity\Calendario;
use App\Entity\Conta;
use App\Entity\Papel;
use App\Entity\Participante;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Uid\Uuid;

/**
 * Única porta para chegar a um calendário (R04).
 * Quem não pode recebe "não encontrado", para não saber nem que ele existe.
 */
final class Acesso
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function peloLink(string $convite): Calendario
    {
        return $this->em->getRepository(Calendario::class)->findOneBy(['convite' => $convite]) ?? throw new NotFoundHttpException();
    }

    public function comoDono(string $id, Conta $conta): Calendario
    {
        $calendario = Uuid::isValid($id) ? $this->em->find(Calendario::class, Uuid::fromString($id)) : null;
        if (!$calendario || Papel::Dono !== $this->papel($calendario, $conta)) {
            throw new NotFoundHttpException();
        }

        return $calendario;
    }

    public function papel(Calendario $calendario, Conta $conta): ?Papel
    {
        return $this->em->getRepository(Participante::class)->findOneBy(['calendario' => $calendario, 'conta' => $conta])?->papel;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $classe
     *
     * @return T
     */
    public function item(string $classe, string $id, Calendario $calendario): object
    {
        $item = Uuid::isValid($id) ? $this->em->getRepository($classe)->findOneBy(['id' => Uuid::fromString($id), 'calendario' => $calendario]) : null;

        return $item ?? throw new NotFoundHttpException();
    }
}
