<?php

namespace App\Repository;

use App\Entity\Activite;
use App\Entity\Creneau;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Creneau> */
class CreneauRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Creneau::class);
    }

    /** Créneaux à venir d'une activité, entre deux dates. @return Creneau[] */
    public function aVenir(Activite $activite, \DateTimeImmutable $du, \DateTimeImmutable $au): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.activite = :a')->setParameter('a', $activite)
            ->andWhere('c.debut >= :du')->setParameter('du', $du)
            ->andWhere('c.debut < :au')->setParameter('au', $au)
            ->orderBy('c.debut', 'ASC')
            ->getQuery()->getResult();
    }

    /** Créneaux d'une journée (tableau de bord). @return Creneau[] */
    public function duJour(\DateTimeImmutable $jour): array
    {
        $debut = $jour->setTime(0, 0);
        return $this->createQueryBuilder('c')
            ->addSelect('a')->join('c.activite', 'a')
            ->andWhere('c.debut >= :d')->setParameter('d', $debut)
            ->andWhere('c.debut < :f')->setParameter('f', $debut->modify('+1 day'))
            ->orderBy('c.debut', 'ASC')
            ->getQuery()->getResult();
    }

    /** Créneaux entre deux dates, éventuellement d'une seule activité (calendrier du back-office). @return Creneau[] */
    public function entre(\DateTimeImmutable $du, \DateTimeImmutable $au, ?Activite $activite = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->addSelect('a')->join('c.activite', 'a')
            ->andWhere('c.debut >= :du')->setParameter('du', $du)
            ->andWhere('c.debut < :au')->setParameter('au', $au)
            ->orderBy('c.debut', 'ASC');
        if ($activite) {
            $qb->andWhere('c.activite = :act')->setParameter('act', $activite);
        }
        return $qb->getQuery()->getResult();
    }

    /** Pour éviter les doublons quand on crée des créneaux récurrents. */
    public function existe(Activite $activite, \DateTimeImmutable $debut): bool
    {
        return (bool) $this->count(['activite' => $activite, 'debut' => $debut]);
    }
}
