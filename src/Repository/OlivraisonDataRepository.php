<?php

namespace App\Repository;

use App\Entity\OlivraisonData;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OlivraisonData>
 *
 * @method OlivraisonData|null find($id, $lockMode = null, $lockVersion = null)
 * @method OlivraisonData|null findOneBy(array $criteria, array $orderBy = null)
 * @method OlivraisonData[]    findAll()
 * @method OlivraisonData[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OlivraisonDataRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OlivraisonData::class);
    }

//    /**
//     * @return OlivraisonData[] Returns an array of OlivraisonData objects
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

//    public function findOneBySomeField($value): ?OlivraisonData
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
