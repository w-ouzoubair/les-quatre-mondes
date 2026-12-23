<?php

namespace App\Repository;

use App\Entity\Commande;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Commande> */
class CommandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commande::class);
    }

    /** Nombre de billets payés aujourd'hui (tableau de bord). */
    public function billetsVendusLe(\DateTimeImmutable $jour): int
    {
        $d = $jour->setTime(0, 0);
        return (int) $this->createQueryBuilder('c')
            ->select('COALESCE(SUM(l.quantite), 0)')
            ->join('c.lignes', 'l')->join('l.produit', 'p')
            ->andWhere('p.type = :t')->setParameter('t', 'billet')
            ->andWhere('c.statut = :s')->setParameter('s', 'payee')
            ->andWhere('c.payeeLe >= :d')->setParameter('d', $d)
            ->andWhere('c.payeeLe < :f')->setParameter('f', $d->modify('+1 day'))
            ->getQuery()->getSingleScalarResult();
    }

    /** Commandes en attente (à traiter). @return Commande[] */
    public function aTraiter(int $max = 8): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('u')->join('c.client', 'u')
            ->andWhere('c.statut = :s')->setParameter('s', 'en_attente')
            ->orderBy('c.creeLe', 'DESC')->setMaxResults($max)
            ->getQuery()->getResult();
    }
}
