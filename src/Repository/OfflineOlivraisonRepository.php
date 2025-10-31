<?php

namespace App\Repository;

use App\Entity\OfflineOlivraison;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OfflineOlivraison>
 *
 * @method OfflineOlivraison|null find($id, $lockMode = null, $lockVersion = null)
 * @method OfflineOlivraison|null findOneBy(array $criteria, array $orderBy = null)
 * @method OfflineOlivraison[]    findAll()
 * @method OfflineOlivraison[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OfflineOlivraisonRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OfflineOlivraison::class);
    }

//    /**
//     * @return OfflineOlivraison[] Returns an array of OfflineOlivraison objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('o.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?OfflineOlivraison
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
