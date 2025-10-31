<?php

namespace App\Repository;

use App\Entity\WholesaleProduct;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WholesaleProduct>
 *
 * @method WholesaleProduct|null find($id, $lockMode = null, $lockVersion = null)
 * @method WholesaleProduct|null findOneBy(array $criteria, array $orderBy = null)
 * @method WholesaleProduct[]    findAll()
 * @method WholesaleProduct[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class WholesaleProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WholesaleProduct::class);
    }

//    /**
//     * @return WholesaleProduct[] Returns an array of WholesaleProduct objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('w')
//            ->andWhere('w.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('w.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?WholesaleProduct
//    {
//        return $this->createQueryBuilder('w')
//            ->andWhere('w.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
