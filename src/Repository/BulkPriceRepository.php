<?php

namespace App\Repository;

use App\Entity\BulkPrice;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BulkPrice>
 *
 * @method BulkPrice|null find($id, $lockMode = null, $lockVersion = null)
 * @method BulkPrice|null findOneBy(array $criteria, array $orderBy = null)
 * @method BulkPrice[]    findAll()
 * @method BulkPrice[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class BulkPriceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BulkPrice::class);
    }

//    /**
//     * @return BulkPrice[] Returns an array of BulkPrice objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('b')
//            ->andWhere('b.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('b.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?BulkPrice
//    {
//        return $this->createQueryBuilder('b')
//            ->andWhere('b.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
