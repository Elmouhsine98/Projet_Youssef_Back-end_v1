<?php

namespace App\Repository;

use App\Entity\PartnerSocialMedia;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PartnerSocialMedia>
 *
 * @method PartnerSocialMedia|null find($id, $lockMode = null, $lockVersion = null)
 * @method PartnerSocialMedia|null findOneBy(array $criteria, array $orderBy = null)
 * @method PartnerSocialMedia[]    findAll()
 * @method PartnerSocialMedia[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PartnerSocialMediaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PartnerSocialMedia::class);
    }

//    /**
//     * @return PartnerSocialMedia[] Returns an array of PartnerSocialMedia objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('a.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?PartnerSocialMedia
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
