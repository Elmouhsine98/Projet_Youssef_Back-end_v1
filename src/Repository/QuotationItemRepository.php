<?php

namespace App\Repository;

use App\Entity\QuotationItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<QuotationItem>
 *
 * @method QuotationItem|null find($id, $lockMode = null, $lockVersion = null)
 * @method QuotationItem|null findOneBy(array $criteria, array $orderBy = null)
 * @method QuotationItem[]    findAll()
 * @method QuotationItem[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class QuotationItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, QuotationItem::class);
    }

//    /**
//     * @return QuotationItem[] Returns an array of QuotationItem objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('q')
//            ->andWhere('q.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('q.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?QuotationItem
//    {
//        return $this->createQueryBuilder('q')
//            ->andWhere('q.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
