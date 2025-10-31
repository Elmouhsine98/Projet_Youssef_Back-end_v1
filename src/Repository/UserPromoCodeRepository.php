<?php

namespace App\Repository;

use App\Entity\PromoCode;
use App\Entity\User;
use App\Entity\UserPromoCode;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserPromoCode>
 *
 * @method UserPromoCode|null find($id, $lockMode = null, $lockVersion = null)
 * @method UserPromoCode|null findOneBy(array $criteria, array $orderBy = null)
 * @method UserPromoCode[]    findAll()
 * @method UserPromoCode[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserPromoCodeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserPromoCode::class);
    }

    public function existsForUserAndPromoCode(User $user, PromoCode $promoCode): bool
    {
        return (bool) $this->createQueryBuilder('upc')
            ->where('upc.user = :user')
            ->andWhere('upc.promoCode = :promoCode')
            ->setParameter('user', $user)
            ->setParameter('promoCode', $promoCode)
            ->getQuery()
            ->getOneOrNullResult();
    }

    //    /**
    //     * @return UserPromoCode[] Returns an array of UserPromoCode objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('u.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?UserPromoCode
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
