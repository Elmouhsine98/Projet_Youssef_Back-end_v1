<?php

namespace App\Repository;

use App\Entity\OfflineOrder;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OfflineOrder>
 *
 * @method OfflineOrder|null find($id, $lockMode = null, $lockVersion = null)
 * @method OfflineOrder|null findOneBy(array $criteria, array $orderBy = null)
 * @method OfflineOrder[]    findAll()
 * @method OfflineOrder[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OfflineOrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OfflineOrder::class);
    }

    public function save(OfflineOrder $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(OfflineOrder $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function updatePaymentStatus(string $reference, string $newPaymentStatus): bool
    {
        $queryBuilder = $this->createQueryBuilder('o')
            ->update()
            ->set('o.paymentStatus', ':newPaymentStatus')
            ->where('o.reference = :reference')
            ->setParameter('newPaymentStatus', $newPaymentStatus)
            ->setParameter('reference', $reference);

        try {
            $affectedRows = $queryBuilder->getQuery()->execute();
            return $affectedRows > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    //    /**
    //     * @return OfflineOrder[] Returns an array of OfflineOrder objects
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

    //    public function findOneBySomeField($value): ?OfflineOrder
    //    {
    //        return $this->createQueryBuilder('o')
    //            ->andWhere('o.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
