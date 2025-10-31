<?php

namespace App\Repository;

use App\Entity\Pack;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Serializer\SerializerInterface;

/**
 * @extends ServiceEntityRepository<Pack>
 *
 * @method Pack|null find($id, $lockMode = null, $lockVersion = null)
 * @method Pack|null findOneBy(array $criteria, array $orderBy = null)
 * @method Pack[]    findAll()
 * @method Pack[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PackRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry, private SerializerInterface $serializerInterface)
    {
        parent::__construct($registry, Pack::class);
    }


    public function save(Pack $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Pack $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findPackIdByUniqId(string $uniqId)
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->where('p.uniqId = :uniqId')
            ->setParameter('uniqId', $uniqId)
            ->getQuery();

        $pack = $queryBuilder->getOneOrNullResult();

        return $pack ? $pack->getId() : null;
    }


    public function findActivePacks()
    {
        $today = new \DateTime();

        $queryBuilder = $this->createQueryBuilder('p')
            ->where('p.status = :status')
            ->andWhere('p.endAt > :today')
            ->andWhere('p.startAt <= :today')
            ->setParameter('status', 1)
            ->setParameter('today', $today)
            ->getQuery()
            ->getResult();

        return $json = $this->serializerInterface->serialize($queryBuilder, 'json', ['groups' => 'pack:all', 'product:all']);
    }


    public function findPopularePacks(int $max)
    {
        $today = new \DateTime();

        $results = $this->createQueryBuilder('p')
            ->select('p')
            ->leftJoin('p.orderItems', 'oi')
            ->where('p.status = :status')
            ->andWhere('p.endAt > :today')
            ->andWhere('p.startAt <= :today')
            ->setParameter('status', 1)
            ->setParameter('today', $today)
            ->groupBy('p.id, p.title')
            ->orderBy('SUM(oi.quantity)', 'DESC')
            ->setMaxResults($max)
            ->getQuery()
            ->getResult();

        return $json = $this->serializerInterface->serialize($results, 'json', ['groups' => 'pack:all']);
    }

    public function getPacks()
    {
        $today = new \DateTime();
        return $this->createQueryBuilder('p')
            ->select('count(p.id) as totalPacks, MIN(p.sellingPrice) as minPrice, MAX(p.sellingPrice) as maxPrice')
            ->where('p.status = :status')
            ->andWhere('p.endAt > :today')
            ->andWhere('p.startAt <= :today')
            ->setParameter('status', 1)
            ->setParameter('today', $today)
            ->getQuery()
            ->getSingleResult();
    }

    public function findPacksByIds(array $packsIds): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.uniqId IN (:packsIds)')
            ->setParameter('packsIds', $packsIds)
            ->getQuery()
            ->getResult();
    }

    public function findPackBySlug(string $slug)
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->where('p.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery();

        $pack = $queryBuilder->getOneOrNullResult();

        if ($pack) {
            return $this->serializerInterface->serialize($pack, 'json', ['groups' => 'pack:all']);
        }

        return null;
    }

    public function findPackByIdSlug(int $id, string $slug)
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->where('p.slug = :slug')
            ->andWhere('p.id != :id')
            ->setParameter('slug', $slug)
            ->setParameter('id', $id)
            ->getQuery();

        $pack = $queryBuilder->getOneOrNullResult();

        if ($pack) {
            return $this->serializerInterface->serialize($pack, 'json', ['groups' => 'pack:all']);
        }

        return null;
    }



    //    /**
    //     * @return Pack[] Returns an array of Pack objects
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

    //    public function findOneBySomeField($value): ?Pack
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
