<?php

namespace App\Repository;

use App\Entity\Wholesale;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Wholesale>
 *
 * @method Wholesale|null find($id, $lockMode = null, $lockVersion = null)
 * @method Wholesale|null findOneBy(array $criteria, array $orderBy = null)
 * @method Wholesale[]    findAll()
 * @method Wholesale[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class WholesaleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Wholesale::class);
    }

//    /**
//     * @return Wholesale[] Returns an array of Wholesale objects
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

//    public function findOneBySomeField($value): ?Wholesale
//    {
//        return $this->createQueryBuilder('w')
//            ->andWhere('w.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
