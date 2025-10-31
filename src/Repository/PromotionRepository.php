<?php

namespace App\Repository;

use App\Entity\Promotion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Promotion>
 *
 * @method Promotion|null find($id, $lockMode = null, $lockVersion = null)
 * @method Promotion|null findOneBy(array $criteria, array $orderBy = null)
 * @method Promotion[]    findAll()
 * @method Promotion[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PromotionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Promotion::class);
    }

    public function save(Promotion $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Promotion $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findDiscountByProductId(int $productId)
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->innerJoin('p.product', 'pr')
            ->where('pr.id = :productId')
            ->andWhere('p.startAt <= :now')
            ->andWhere('p.endAt >= :now')
            ->andWhere('p.status = :status')
            ->setParameter('productId', $productId)
            ->setParameter('now', new \DateTime())
            ->setParameter('status', 1)
            ->getQuery();

        $promotion = $queryBuilder->getOneOrNullResult();

        return $promotion ? $promotion->getDiscount() : null;
    }

    public function findProductIdsWithActivePromotions(): array
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->select('DISTINCT pr.id AS productId')
            ->innerJoin('p.product', 'pr')
            ->where('p.startAt <= :now')
            ->andWhere('p.endAt >= :now')
            ->andWhere('p.status = :status')
            ->setParameter('now', new \DateTime())
            ->setParameter('status', 1)
            ->getQuery();

        $results = $queryBuilder->getResult();
        $productIds = [];

        foreach ($results as $result) {
            $productIds[] = $result['productId'];
        }

        return $productIds;
    }

    //    /**
    //     * @return Promotion[] Returns an array of Promotion objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Promotion
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
