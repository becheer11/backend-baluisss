<?php

namespace App\Repository;

use App\Entity\RDV;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RDV>
 */
class RdvRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RDV::class);
    }

    public function findByFilters(array $filters, int $page, int $limit): array
    {
        $qb = $this->createQueryBuilder('r')
            ->orderBy('r.createdAt', 'DESC');

        if (!empty($filters['status'])) {
            $qb->andWhere('r.status = :status')
               ->setParameter('status', $filters['status']);
        }

        if (!empty($filters['serviceType'])) {
            $qb->andWhere('r.serviceType = :serviceType')
               ->setParameter('serviceType', $filters['serviceType']);
        }

        $qb->setFirstResult(($page - 1) * $limit)
           ->setMaxResults($limit);

        return $qb->getQuery()->getResult();
    }

    public function findConflictingSlot(string $serviceType, \DateTimeInterface $datetime): ?RDV
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.serviceType = :serviceType')
            ->andWhere('r.appointmentDate = :datetime')
            ->andWhere('r.status = :status')
            ->setParameter('serviceType', $serviceType)
            ->setParameter('datetime', $datetime)
            ->setParameter('status', 'confirmed')
            ->getQuery()
            ->getOneOrNullResult();
    }
}
