<?php

namespace App\Repository;

use App\Entity\Category;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Serializer\SerializerInterface;

/**
 * @extends ServiceEntityRepository<Category>
 *
 * @method Category|null find($id, $lockMode = null, $lockVersion = null)
 * @method Category|null findOneBy(array $criteria, array $orderBy = null)
 * @method Category[]    findAll()
 * @method Category[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry, private SerializerInterface $serializerInterface)
    {
        parent::__construct($registry, Category::class);
    }

    public function save(Category $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Category $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findParentsCategories()
    {
        $results = $this->createQueryBuilder('c')
            ->where('c.subCategory IS NOT EMPTY or c.parent IS NULL')
            ->getQuery()
            ->getResult();
        return $json = $this->serializerInterface->serialize($results, 'json', ['groups' => 'category:all']);
    }

    public function checkCategorieBySlugAndParent(string $slug, int $parent_id)
    {
        $category = $this->createQueryBuilder('c')
            ->select('c.id', 'c.title', 'c.slug', 'IDENTITY(c.parent) as parent_id')
            ->where('c.slug = :slug')
            ->andWhere('c.parent = :parent_id')
            ->setParameter('slug', $slug)
            ->setParameter('parent_id', $parent_id)
            ->getQuery()
            ->getOneOrNullResult();

        unset($category[0]);

        return $this->serializerInterface->serialize($category, 'json', ['groups' => 'category:all']);
    }

    public function checkSubCategorieBySlug(string $slug)
    {
        $category = $this->createQueryBuilder('c')
            ->select('c.id', 'c.title', 'c.slug', 'IDENTITY(c.parent) as parent_id')
            ->where('c.slug = :slug')
            ->andWhere('c.parent IS NOT NULL')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();

        unset($category[0]);

        return $this->serializerInterface->serialize($category, 'json', ['groups' => 'category:all']);
    }

    public function checkCategorieBySlug(string $slug)
    {
        $category = $this->createQueryBuilder('c')
            ->select('c.id', 'c.title', 'c.slug', 'IDENTITY(c.parent) as parent_id')
            ->where('c.slug = :slug')
            ->andWhere('c.subCategory IS NOT EMPTY or c.parent is NULL')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();

        unset($category[0]);

        return $this->serializerInterface->serialize($category, 'json', ['groups' => 'category:all']);
    }

    public function checkCategorieBySlugg(string $slug)
    {
        $category = $this->createQueryBuilder('c')
            ->select('c.id', 'c.title', 'c.slug', 'IDENTITY(c.parent) as parent_id')
            ->where('c.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();

        if ($category !== null) {
            $parentId = $category['parent_id'];
            $parentCategory = null;

            if ($parentId !== null) {
                $parentCategory = $this->createQueryBuilder('p')
                    ->select('p.id', 'p.title', 'p.slug')
                    ->where('p.id = :parent_id')
                    ->setParameter('parent_id', $parentId)
                    ->getQuery()
                    ->getOneOrNullResult();
            }

            $category['parent'] = $parentCategory;

            unset($category[0]);
        }

        return $this->serializerInterface->serialize($category, 'json', ['groups' => 'category:all']);
    }


    public function findSubCategories(string $slug)
    {
        $category = $this->findOneBy(['slug' => $slug]);

        if (!$category) {
            return [];
        }

        $subcategories = $this->createQueryBuilder('c')
            ->select('c.id', 'c.title', 'c.image', 'c.slug')
            ->where('c.parent = :category')
            ->setParameter('category', $category)
            ->getQuery()
            ->getResult();

        return $subcategories;
    }




    //    /**
    //     * @return Category[] Returns an array of Category objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('c.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Category
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
