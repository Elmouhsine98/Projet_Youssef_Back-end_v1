<?php

namespace App\Repository;

use App\Entity\ExcludedIngredient;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ExcludedIngredient>
 *
 * @method ExcludedIngredient|null find($id, $lockMode = null, $lockVersion = null)
 * @method ExcludedIngredient|null findOneBy(array $criteria, array $orderBy = null)
 * @method ExcludedIngredient[]    findAll()
 * @method ExcludedIngredient[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ExcludedIngredientRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ExcludedIngredient::class);
    }

//    /**
//     * @return ExcludedIngredient[] Returns an array of ExcludedIngredient objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('e')
//            ->andWhere('e.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('e.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?ExcludedIngredient
//    {
//        return $this->createQueryBuilder('e')
//            ->andWhere('e.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
