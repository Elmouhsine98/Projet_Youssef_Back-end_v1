<?php

namespace App\Repository;

use App\Entity\WebsiteInfo;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WebsiteInfo>
 *
 * @method WebsiteInfo|null find($id, $lockMode = null, $lockVersion = null)
 * @method WebsiteInfo|null findOneBy(array $criteria, array $orderBy = null)
 * @method WebsiteInfo[]    findAll()
 * @method WebsiteInfo[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class WebsiteInfoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WebsiteInfo::class);
    }

//    /**
//     * @return WebsiteInfo[] Returns an array of WebsiteInfo objects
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

//    public function findOneBySomeField($value): ?WebsiteInfo
//    {
//        return $this->createQueryBuilder('w')
//            ->andWhere('w.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
