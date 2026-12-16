<?php

namespace App\Repository;

use App\Entity\Infraction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class InfractionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Infraction::class);
    }

    public function rechercher(?int $ecurieId, ?int $piloteId, ?\DateTime $date): array
    {
        $qb = $this->createQueryBuilder('i')
            ->leftJoin('i.pilote', 'p')
            ->leftJoin('i.ecurie', 'e')
            ->leftJoin('p.ecurie', 'pe')
            ->orderBy('i.date', 'DESC');

        if ($ecurieId != null) {
            $qb->andWhere('e.id = :ecurie OR pe.id = :ecurie')
                ->setParameter('ecurie', $ecurieId);
        }

        if ($piloteId != null) {
            $qb->andWhere('p.id = :pilote')
                ->setParameter('pilote', $piloteId);
        }

        if ($date != null) {
            $debut = clone $date;
            $debut->setTime(0, 0, 0);
            $fin = clone $date;
            $fin->setTime(23, 59, 59);
            $qb->andWhere('i.date BETWEEN :debut AND :fin')
                ->setParameter('debut', $debut)
                ->setParameter('fin', $fin);
        }

        return $qb->getQuery()->getResult();
    }
}
