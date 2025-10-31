<?php

namespace App\Repository;

use App\Entity\BulkQuantity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BulkQuantity>
 *
 * @method BulkQuantity|null find($id, $lockMode = null, $lockVersion = null)
 * @method BulkQuantity|null findOneBy(array $criteria, array $orderBy = null)
 * @method BulkQuantity[]    findAll()
 * @method BulkQuantity[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class BulkQuantityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BulkQuantity::class);
    }

//    /**
//     * @return BulkQuantity[] Returns an array of BulkQuantity objects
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

//    public function findOneBySomeField($value): ?BulkQuantity
//    {
//        return $this->createQueryBuilder('b')
//            ->andWhere('b.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
