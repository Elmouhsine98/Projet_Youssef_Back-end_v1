<?php

namespace App\Repository;

use App\Entity\BulkProduct;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BulkProduct>
 *
 * @method BulkProduct|null find($id, $lockMode = null, $lockVersion = null)
 * @method BulkProduct|null findOneBy(array $criteria, array $orderBy = null)
 * @method BulkProduct[]    findAll()
 * @method BulkProduct[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class BulkProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BulkProduct::class);
    }

//    /**
//     * @return BulkProduct[] Returns an array of BulkProduct objects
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

//    public function findOneBySomeField($value): ?BulkProduct
//    {
//        return $this->createQueryBuilder('b')
//            ->andWhere('b.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
