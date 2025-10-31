<?php

namespace App\Repository;

use App\Entity\UserAddress;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserAddress>
 *
 * @method UserAddress|null find($id, $lockMode = null, $lockVersion = null)
 * @method UserAddress|null findOneBy(array $criteria, array $orderBy = null)
 * @method UserAddress[]    findAll()
 * @method UserAddress[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserAddressRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserAddress::class);
    }

    public function save(UserAddress $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(UserAddress $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findUserdeliveryAddress($user_id)
    {
        $result = $this->createQueryBuilder('u')
            ->andWhere("u.user = :user_id and u.addressType = 'delivery' ")
            ->setParameter('user_id', $user_id)
            ->getQuery();
        return $result->getResult();
    }

    public function findUserbillingAddress($user_id)
    {
        $result = $this->createQueryBuilder('u')
            ->andWhere("u.user = :user_id and u.addressType = 'billing' ")
            ->setParameter('user_id', $user_id)
            ->getQuery();
        return $result->getResult();
    }


    public function findUserAddressById($user_id, $address_id)
    {
        $result = $this->createQueryBuilder('u')
            ->andWhere('u.user = :user_id')
            ->andWhere('u.id = :address_id')
            ->setParameter('user_id', $user_id)
            ->setParameter('address_id', $address_id)
            ->getQuery();
        return $result->getResult();
    }


    public function checkUserAddress($userId, $addressType)
    {
        $result = $this->createQueryBuilder('ua')
            ->select('count(ua.id)')
            ->andWhere('ua.user = :userId')
            ->andWhere('ua.addressType = :addressType')
            ->setParameter('userId', $userId)
            ->setParameter('addressType', $addressType)
            ->getQuery()
            ->getSingleScalarResult();

        return $result;
    }


    //    /**
    //     * @return UserAddress[] Returns an array of UserAddress objects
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

    //    public function findOneBySomeField($value): ?UserAddress
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
