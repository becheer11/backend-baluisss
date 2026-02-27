<?php

namespace App\Repository;

use App\Entity\DisabledDate;
use App\Entity\RDV;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DisabledDate>
 */
class DisabledDateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DisabledDate::class);
    }

    public function findDatesByServiceType(string $serviceType): array
    {
        $results = $this->createQueryBuilder('d')
            ->select('d.date')
            ->where('d.serviceType = :serviceType')
            ->setParameter('serviceType', $serviceType)
            ->getQuery()
            ->getResult();

        return array_map(function($res) {
            return $res['date']->format('Y-m-d');
        }, $results);
    }

    public function deleteByRdv(RDV $rdv): void
    {
        $this->createQueryBuilder('d')
            ->delete()
            ->where('d.rdv = :rdv')
            ->setParameter('rdv', $rdv)
            ->getQuery()
            ->execute();
    }
}
