<?php

namespace App\Repository;

use App\Entity\WholesaleQuantity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WholesaleQuantity>
 *
 * @method WholesaleQuantity|null find($id, $lockMode = null, $lockVersion = null)
 * @method WholesaleQuantity|null findOneBy(array $criteria, array $orderBy = null)
 * @method WholesaleQuantity[]    findAll()
 * @method WholesaleQuantity[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class WholesaleQuantityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WholesaleQuantity::class);
    }

//    /**
//     * @return WholesaleQuantity[] Returns an array of WholesaleQuantity objects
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

//    public function findOneBySomeField($value): ?WholesaleQuantity
//    {
//        return $this->createQueryBuilder('w')
//            ->andWhere('w.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
