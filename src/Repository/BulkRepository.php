<?php

namespace App\Repository;

use App\Entity\Bulk;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Bulk>
 *
 * @method Bulk|null find($id, $lockMode = null, $lockVersion = null)
 * @method Bulk|null findOneBy(array $criteria, array $orderBy = null)
 * @method Bulk[]    findAll()
 * @method Bulk[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class BulkRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Bulk::class);
    }

//    /**
//     * @return Bulk[] Returns an array of Bulk objects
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

//    public function findOneBySomeField($value): ?Bulk
//    {
//        return $this->createQueryBuilder('b')
//            ->andWhere('b.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
