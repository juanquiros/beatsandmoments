<?php

namespace App\Repository;

use App\Entity\Visit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Visit>
 */
class VisitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Visit::class);
    }

    public function countTotal(): int
    {
        return (int) $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countForCurrentMonth(): int
    {
        $start = (new \DateTimeImmutable('first day of this month midnight'))->setTime(0, 0);
        $end = (new \DateTimeImmutable('first day of next month midnight'))->setTime(0, 0);

        return (int) $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->andWhere('v.visitedAt >= :start')
            ->andWhere('v.visitedAt < :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countForCurrentYear(): int
    {
        $start = (new \DateTimeImmutable('first day of January'))->setTime(0, 0);
        $end = $start->modify('+1 year');

        return (int) $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->andWhere('v.visitedAt >= :start')
            ->andWhere('v.visitedAt < :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return array<int, array{source: string, total: int}>
     */
    public function groupBySourceForCurrentMonth(): array
    {
        $start = (new \DateTimeImmutable('first day of this month midnight'))->setTime(0, 0);
        $end = (new \DateTimeImmutable('first day of next month midnight'))->setTime(0, 0);

        return $this->createQueryBuilder('v')
            ->select('v.source AS source, COUNT(v.id) AS total')
            ->andWhere('v.visitedAt >= :start')
            ->andWhere('v.visitedAt < :end')
            ->groupBy('v.source')
            ->orderBy('total', 'DESC')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * @return array<int, array{source: string, total: int}>
     */
    public function groupBySourceForCurrentYear(): array
    {
        $start = (new \DateTimeImmutable('first day of January'))->setTime(0, 0);
        $end = $start->modify('+1 year');

        return $this->createQueryBuilder('v')
            ->select('v.source AS source, COUNT(v.id) AS total')
            ->andWhere('v.visitedAt >= :start')
            ->andWhere('v.visitedAt < :end')
            ->groupBy('v.source')
            ->orderBy('total', 'DESC')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getArrayResult();
    }
}
