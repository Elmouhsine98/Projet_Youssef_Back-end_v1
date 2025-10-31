<?php

namespace App\Repository;

use App\Entity\Reviews;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Serializer\SerializerInterface;

/**
 * @extends ServiceEntityRepository<Reviews>
 *
 * @method Reviews|null find($id, $lockMode = null, $lockVersion = null)
 * @method Reviews|null findOneBy(array $criteria, array $orderBy = null)
 * @method Reviews[]    findAll()
 * @method Reviews[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ReviewsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry, private SerializerInterface $serializerInterface)
    {
        parent::__construct($registry, Reviews::class);
    }

    public function save(Reviews $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Reviews $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findReviewsByProduct($productId)
    {
        $result =
            $this->createQueryBuilder('r')
            ->andWhere("r.product = :productId")
            ->andWhere('r.status = :status')
            ->setParameter('productId', $productId)
            ->setParameter('status', 'accepted')
            ->getQuery()
            ->getResult();
        return $result;

    }

    public function findReviewsByPack($packId)
    {
        $result =
            $this->createQueryBuilder('r')
            ->andWhere("r.pack = :packId")
            ->andWhere('r.status = :status')
            ->setParameter('packId', $packId)
            ->setParameter('status', 'accepted')
            ->getQuery()
            ->getResult();
        return $result;
    }

    public function findReviewsByUser($userId)
    {
        $result =
            $this->createQueryBuilder('r')
            ->andWhere("r.user = :userId")
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getResult();
        return $result;
    }

    public function findReviewsByProductAndUser($productId, $userId)
    {
        $result =
            $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where("r.product = :productId")
            ->andWhere("r.user = :userId")
            ->setParameter('productId', $productId)
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();
        return $result;
    }

    public function findReviewsByPackAndUser($packId, $userId)
    {
        $result =
            $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where("r.pack = :packId")
            ->andWhere("r.user = :userId")
            ->setParameter('packId', $packId)
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();
        return $result;
    }


}
