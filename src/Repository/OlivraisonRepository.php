<?php

namespace App\Repository;

use App\Entity\Olivraison;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Olivraison>
 *
 * @method Olivraison|null find($id, $lockMode = null, $lockVersion = null)
 * @method Olivraison|null findOneBy(array $criteria, array $orderBy = null)
 * @method Olivraison[]    findAll()
 * @method Olivraison[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OlivraisonRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Olivraison::class);
    }

//    /**
//     * @return Olivraison[] Returns an array of Olivraison objects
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

//    public function findOneBySomeField($value): ?Olivraison
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
