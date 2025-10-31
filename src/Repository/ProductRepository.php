<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Serializer\SerializerInterface;


/**
 * @extends ServiceEntityRepository<Product>
 *
 * @method Product|null find($id, $lockMode = null, $lockVersion = null)
 * @method Product|null findOneBy(array $criteria, array $orderBy = null)
 * @method Product[]    findAll()
 * @method Product[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry, private SerializerInterface $serializerInterface)
    {
        parent::__construct($registry, Product::class);
    }

    public function save(Product $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Product $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }


    public function findOneByBarcode(string $barcode): ?array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.barcode = :barcode')
            ->setParameter('barcode', $barcode)
            ->getQuery()
            ->getResult();
    }


    // Start Best Seller
    public function totalBestSeller()
    {
        return $this->createQueryBuilder('p')
            ->select('count(p.id) as totalProducts, MIN(p.sellingPrice) as minPrice, MAX(p.sellingPrice) as maxPrice')
            ->where('p.disponibilite = :disponibilite')
            ->andWhere('p.bestseller = :bestseller')
            ->setParameter('disponibilite', 'enstock')
            ->setParameter('bestseller', 'enable')
            ->getQuery()
            ->getSingleResult();
    }

    public function findTotalBestSellerByBrand(string $brandslug)
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.brand', 'm')
            ->where('m.slug = :brandslug')
            ->andWhere('p.disponibilite = :disponibilite')
            ->andWhere('p.bestseller = :bestseller')
            ->select('count(p.id) as totalProducts, MIN(p.sellingPrice) as minPrice, MAX(p.sellingPrice) as maxPrice')
            ->setParameter('brandslug', $brandslug)
            ->setParameter('disponibilite', 'enstock')
            ->setParameter('bestseller', 'enable')
            ->getQuery()
            ->getSingleResult();
    }

    public function findTotalBestSellerByCategory(string $categoryslug)
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.category', 'c')
            ->select('count(p.id) as totalProducts, MIN(p.sellingPrice) as minPrice, MAX(p.sellingPrice) as maxPrice')
            ->where('c.slug = :categoryslug')
            ->andWhere('p.disponibilite = :disponibilite')
            ->andWhere('p.bestseller = :bestseller')
            ->setParameter('categoryslug', $categoryslug)
            ->setParameter('disponibilite', 'enstock')
            ->setParameter('bestseller', 'enable')
            ->getQuery()
            ->getSingleResult();
    }
    // End Best Seller

    // Start Promotion
    public function totalPromotion()
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.promotions', 'pr')
            ->select('count(p.id) as totalProducts, MIN(p.sellingPrice) as minPrice, MAX(p.sellingPrice) as maxPrice')
            ->where('pr.id IS NOT NULL')
            ->andWhere('p.disponibilite = :disponibilite')
            ->setParameter('disponibilite', 'enstock')
            ->getQuery()
            ->getSingleResult();
    }

    public function findTotalPromotionByBrand(string $brandslug)
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.promotions', 'pr')
            ->innerJoin('p.brand', 'm')
            ->where('pr.id IS NOT NULL')
            ->andWhere('m.slug = :brandslug')
            ->andWhere('p.disponibilite = :disponibilite')
            ->select('count(p.id) as totalProducts, MIN(p.sellingPrice) as minPrice, MAX(p.sellingPrice) as maxPrice')
            ->setParameter('brandslug', $brandslug)
            ->setParameter('disponibilite', 'enstock')
            ->getQuery()
            ->getSingleResult();
    }

    public function findTotalPromotionByCategory(string $categoryslug)
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.promotions', 'pr')
            ->innerJoin('p.category', 'c')
            ->select('count(p.id) as totalProducts, MIN(p.sellingPrice) as minPrice, MAX(p.sellingPrice) as maxPrice')
            ->where('pr.id IS NOT NULL')
            ->andWhere('c.slug = :categoryslug')
            ->andWhere('p.disponibilite = :disponibilite')
            ->setParameter('categoryslug', $categoryslug)
            ->setParameter('disponibilite', 'enstock')
            ->getQuery()
            ->getSingleResult();
    }
    // End Promotion


    // Start Latest
    public function totalLatest()
    {
        return $this->createQueryBuilder('p')
            ->select('count(p.id) as totalProducts, MIN(p.sellingPrice) as minPrice, MAX(p.sellingPrice) as maxPrice')
            ->where('p.disponibilite = :disponibilite')
            ->andWhere('p.latest = :latest')
            ->setParameter('disponibilite', 'enstock')
            ->setParameter('latest', 'enable')
            ->getQuery()
            ->getSingleResult();
    }

    public function findTotalLatestByBrand(string $brandslug)
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.brand', 'm')
            ->where('m.slug = :brandslug')
            ->andWhere('p.disponibilite = :disponibilite')
            ->andWhere('p.latest = :latest')
            ->select('count(p.id) as totalProducts, MIN(p.sellingPrice) as minPrice, MAX(p.sellingPrice) as maxPrice')
            ->setParameter('brandslug', $brandslug)
            ->setParameter('disponibilite', 'enstock')
            ->setParameter('latest', 'enable')
            ->getQuery()
            ->getSingleResult();
    }

    public function findTotalLatestByCategory(string $categoryslug)
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.category', 'c')
            ->select('count(p.id) as totalProducts, MIN(p.sellingPrice) as minPrice, MAX(p.sellingPrice) as maxPrice')
            ->where('c.slug = :categoryslug')
            ->andWhere('p.disponibilite = :disponibilite')
            ->andWhere('p.latest = :latest')
            ->setParameter('categoryslug', $categoryslug)
            ->setParameter('disponibilite', 'enstock')
            ->setParameter('latest', 'enable')
            ->getQuery()
            ->getSingleResult();
    }
    // End Latest

    public function findPopulareProducts(int $max)
    {
        $results = $this->createQueryBuilder('p')
            ->select('p')
            ->leftJoin('p.orderItems', 'oi')
            ->where('p.disponibilite = :disponibilite')
            ->andWhere('oi.id IS NOT NULL')
            ->setParameter('disponibilite', 'enstock')
            ->groupBy('p.id, p.title')
            ->orderBy('SUM(oi.quantity)', 'DESC')
            ->setMaxResults($max)
            ->getQuery()
            ->getResult();

        return $json = $this->serializerInterface->serialize($results, 'json', ['groups' => 'product:all']);
    }

    public function getProducts()
    {
        return $this->createQueryBuilder('p')
            ->select('count(p.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getTotalProducts()
    {
        return $this->createQueryBuilder('p')
            ->select('count(p.id) as totalProducts, MIN(p.sellingPrice) as minPrice, MAX(p.sellingPrice) as maxPrice')
            ->where('p.disponibilite = :disponibilite')
            ->setParameter('disponibilite', 'enstock')
            ->getQuery()
            ->getSingleResult();
    }

    public function getTotalProductsByBrand(string $brandslug)
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.brand', 'm')
            ->where('m.slug = :brandslug')
            ->andWhere('p.disponibilite = :disponibilite')
            ->select('count(p.id) as totalProducts, MIN(p.sellingPrice) as minPrice, MAX(p.sellingPrice) as maxPrice')
            ->setParameter('brandslug', $brandslug)
            ->setParameter('disponibilite', 'enstock')
            ->getQuery()
            ->getSingleResult();
    }

    public function getTotalProductsByCategory(string $categoryslug)
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.category', 'c')
            ->select('count(p.id) as totalProducts, MIN(p.sellingPrice) as minPrice, MAX(p.sellingPrice) as maxPrice')
            ->where('c.slug = :categoryslug')
            ->andWhere('p.disponibilite = :disponibilite')
            ->setParameter('categoryslug', $categoryslug)
            ->setParameter('disponibilite', 'enstock')
            ->getQuery()
            ->getSingleResult();
    }


    public function searchProductByTitle(string $title)
    {
        $results =  $this->createQueryBuilder('p')
            ->where('p.title LIKE :title')
            ->andWhere('p.disponibilite = :disponibilite')
            ->setParameter('disponibilite', 'enstock')
            ->setParameter('title', '%' . $title . '%')
            ->getQuery()
            ->getResult();

        return $json = $this->serializerInterface->serialize($results, 'json', ['groups' => 'product:all']);
    }

    public function findProductsOrderByPrice()
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->leftJoin('p.promotions', 'pr')
            ->where('pr.id IS NULL')
            ->andWhere('p.disponibilite = :disponibilite')
            ->setParameter('disponibilite', 'enstock')
            ->orderBy('p.sellingPrice', 'DESC')
            ->getQuery();

        $results = $queryBuilder->getResult();

        return $results;
    }

    public function getTopSellingProducts(): array
    {
        return $this->createQueryBuilder('p')
            ->select('p.id, p.title, SUM(oi.quantity) as totalQuantitySold, (SUM(oi.quantity) * oi.price) as totalPrice')
            ->leftJoin('p.orderItems', 'oi')
            ->where('p.disponibilite = :disponibilite')
            ->setParameter('disponibilite', 'enstock')
            ->groupBy('p.id, p.title')
            ->orderBy('totalQuantitySold', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();
    }

    public function findBestSellerProducts(): array
    {
        return $this->createQueryBuilder('p')
            ->select('p.id, p.title, SUM(oi.quantity) as totalQuantitySold, (SUM(oi.quantity) * oi.price) as totalPrice')
            ->leftJoin('p.orderItems', 'oi')
            ->where('p.disponibilite = :disponibilite')
            ->andWhere('oi.id IS NOT NULL')
            ->setParameter('disponibilite', 'enstock')
            ->groupBy('p.id, p.title')
            ->orderBy('totalQuantitySold', 'DESC')
            ->setMaxResults(16)
            ->getQuery()
            ->getResult();
    }

    public function findAllProducts()
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->select('p.id, p.title,p.slug, p.sellingPrice')
            ->where('p.disponibilite = :disponibilite')
            ->setParameter('disponibilite', 'enstock')
            ->getQuery();

        $results = $queryBuilder->getResult();

        return $json = $this->serializerInterface->serialize($results, 'json', ['groups' => 'product:all']);
    }


    public function UpdateStock($product_id, $quantity)
    {
        $entityManager = $this->getEntityManager();

        $queryBuilder = $entityManager->createQueryBuilder();

        $queryBuilder
            ->update(Product::class, 'p')
            ->set('p.stock', 'p.stock - :quantity')
            ->where('p.id = :product_id')
            ->setParameter('quantity', $quantity)
            ->setParameter('product_id', $product_id);

        $query = $queryBuilder->getQuery();
        $query->execute();
    }

    public function findProductBySlug(string $slug)
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->where('p.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery();

        $product = $queryBuilder->getOneOrNullResult();

        if ($product) {
            return $this->serializerInterface->serialize($product, 'json', ['groups' => ['product:all']]);
        }

        return null;
    }

    public function checkProductBySlugAndBrand(string $slug, int $brand)
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->where('p.slug = :slug')
            ->andWhere('p.brand = :brand')
            ->setParameter('slug', $slug)
            ->setParameter('brand', $brand)
            ->getQuery();

        $product = $queryBuilder->getOneOrNullResult();

        if ($product) {
            return $this->serializerInterface->serialize($product, 'json', ['groups' => 'product:all']);
        }

        return null;
    }

    public function checkProductBySlugAndBrandCategory(string $slug, int $brand, int $category)
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->innerJoin('p.category', 'c')
            ->where('c.id = :category')
            ->andWhere('p.slug = :slug')
            ->andWhere('p.brand = :brand')
            ->setParameter('slug', $slug)
            ->setParameter('brand', $brand)
            ->setParameter('category', $category)
            ->getQuery();

        $product = $queryBuilder->getOneOrNullResult();

        if ($product) {
            return $this->serializerInterface->serialize($product, 'json', ['groups' => 'product:all']);
        }

        return null;
    }


    // Check Update Product
    public function checkProductBySlugId(int $id, string $slug)
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->where('p.slug = :slug')
            ->andWhere('p.id != :id')
            ->setParameter('id', $id)
            ->setParameter('slug', $slug)
            ->getQuery();

        $product = $queryBuilder->getOneOrNullResult();

        if ($product) {
            return $this->serializerInterface->serialize($product, 'json', ['groups' => 'product:all']);
        }

        return null;
    }

    public function checkProductBySlugIdBrand(int $id, string $slug,  int $brand)
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->where('p.slug = :slug')
            ->andWhere('p.brand = :brand')
            ->andWhere('p.id != :id')
            ->setParameter('id', $id)
            ->setParameter('slug', $slug)
            ->setParameter('brand', $brand)
            ->getQuery();

        $product = $queryBuilder->getOneOrNullResult();

        if ($product) {
            return $this->serializerInterface->serialize($product, 'json', ['groups' => 'product:all']);
        }

        return null;
    }

    public function checkProductBySlugIdBrandCategory(int $id, string $slug,  int $brand, int $category)
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->innerJoin('p.category', 'c')
            ->where('c.id = :category')
            ->andWhere('p.slug = :slug')
            ->andWhere('p.brand = :brand')
            ->andWhere('p.id != :id')
            ->setParameter('id', $id)
            ->setParameter('slug', $slug)
            ->setParameter('brand', $brand)
            ->setParameter('category', $category)
            ->getQuery();

        $product = $queryBuilder->getOneOrNullResult();

        if ($product) {
            return $this->serializerInterface->serialize($product, 'json', ['groups' => 'product:all']);
        }

        return null;
    }

    public function updateDisponibilite(string $id, string $disponibilite): bool
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->update()
            ->set('p.disponibilite', ':disponibilite')
            ->where('p.id = :id')
            ->setParameter('disponibilite', $disponibilite)
            ->setParameter('id', $id);

        try {
            $affectedRows = $queryBuilder->getQuery()->execute();
            return $affectedRows > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function updateBestseller(string $id, string $bestseller): bool
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->update()
            ->set('p.bestseller', ':bestseller')
            ->where('p.id = :id')
            ->setParameter('bestseller', $bestseller)
            ->setParameter('id', $id);

        try {
            $affectedRows = $queryBuilder->getQuery()->execute();
            return $affectedRows > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function findTotalProductByCategory(string $category)
    {
        $data = $this->createQueryBuilder('p')
            ->innerJoin('p.category', 'c')
            ->select('count(p.id)')
            ->where('c.id = :category')
            // ->andWhere('p.disponibilite = :disponibilite')
            // ->andWhere('p.bestseller = :bestseller')
            ->setParameter('category', $category)
            // ->setParameter('disponibilite', 'enstock')
            // ->setParameter('bestseller', 'enable')
            ->getQuery()
            ->getSingleResult();

        return $data[1];
    }


    //    /**
    //     * @return Product[] Returns an array of Product objects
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

    //    public function findOneBySomeField($value): ?Product
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
