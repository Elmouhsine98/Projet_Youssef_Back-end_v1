<?php

namespace App\Controller;

use App\Entity\Product;
use App\Repository\ProductRepository;
use App\Services\ProductService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ProductController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProductService $productService,
        private Security $security
    ) {}

    // #[IsGranted(
    //     attribute: 'ACCESS_ROUTE',
    //     subject: new Expression('service("doctrine").getRepository("App\\Entity\\Route").findOneBy(["name" => "ADD_PRODUCT"])')
    // )]
    // #[IsGranted('ACCESS_ROUTE', subject: 'route')]
    // public function __invoke(Request $request, Route $route): Response
    public function __invoke(Request $request): Response
    {
        // $routeName = 'ADD_PRODUCT';

        // if (!$this->security->isGranted('ACCESS_ROUTE', $routeName)) {
        //     throw $this->createAccessDeniedException('Access Denied.');
        // }

        try {
            $this->productService->createProduct($request);
            return new Response('Product added successfully', Response::HTTP_CREATED);
        } catch (Exception $e) {
            return new Response('Error: ' . $e->getMessage(), Response::HTTP_BAD_REQUEST);
        }
    }


    // #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    // #[Route('api/product/update/{id}', name: 'update_products', methods: ['PUT'])]
    public function __invokePUT(Request $request, $id): Response
    {
        try {
            $this->productService->updateProduct($request, $id);
            return new Response('Product updated successfully', Response::HTTP_OK);
        } catch (Exception $e) {
            return new Response('Error: ' . $e->getMessage(), Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/api/product/by-barcodes', name: 'products_by_barcodes', methods: ['POST'])]
    public function gindOneByBarcode(Request $request, ProductRepository $productRepository): JsonResponse
    {
        $barcodes = $request->toArray()['barcodes'] ?? [];

        if (!is_array($barcodes)) {
            return $this->json(['error' => 'barcodes must be an array'], 400);
        }

        $results = [];
        $notFound = [];

        foreach ($barcodes as $barcode) {
            $product = $productRepository->findOneByBarcode($barcode);
            if (count($product) > 1) {
                dump("DUPLICATE FOUND: $barcode (" . count($product) . " matches)");
            }
            if ($product) {
                $results[] = $product;
            } else {
                $notFound[] = $barcode;
            }
        }

        return $this->json([
            'found' => $results,
            'not_found' => $notFound
        ], 200, [], ['groups' => ['product:all']]);
    }

    #[Route('/api/product/by-barcode/{barcode}', name: 'product_by_barcode', methods: ['GET'])]
    public function getByBarcode(string $barcode, ProductRepository $productRepository): JsonResponse
    {
        $product = $productRepository->findOneByBarcode($barcode);

        if (!$product) {
            return $this->json(['error' => 'Product not found'], 404);
        }

        return $this->json($product, 200, [], ['groups' => ['product:all']]);
    }

    public function updateProductPositions(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!is_array($data)) {
                return new JsonResponse(['error' => 'Invalid JSON format'], Response::HTTP_BAD_REQUEST);
            }

            $this->productService->handleProductPosition($data);

            return new JsonResponse(['message' => 'Product positions updated successfully'], Response::HTTP_OK);
        } catch (Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('api/product/no-promotion', name: 'products_no_promotion', methods: ['GET'])]
    public function findProductsOrderByPrice(): Response
    {
        $products = $this->entityManager->getRepository(Product::class)->findProductsOrderByPrice();

        return $this->json([
            'products' => $products,
        ]);
    }

    #[Route('api/product/top-selling', name: 'top_selling_products', methods: ['GET'])]
    public function getTopSellingProducts(): Response
    {
        $ProductsSold = $this->entityManager->getRepository(Product::class)->getTopSellingProducts();

        return $this->json([
            'topSelling' => $ProductsSold,
        ]);
    }

    #[Route('api/product/best-seller', name: 'best_selling_products', methods: ['GET'])]
    public function findBestSellerProducts(): Response
    {
        $ProductsSold = $this->entityManager->getRepository(Product::class)->findBestSellerProducts();

        return $this->json($ProductsSold);
    }

    // =================================== Update check
    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/check-product-by-sid/{id}/{slug}', name: 'check_product_by_sid', methods: ['GET'])]
    public function checkProductBySlugId(int $id, string $slug): Response
    {
        $product = $this->entityManager->getRepository(Product::class)->checkProductBySlugId($id, $slug);
        $prod = json_decode($product, true);

        if (!$prod) {
            return $this->json([
                'message' => "Not Found",
            ]);
        } else {
            return $this->json([
                'message' => "Found",
            ]);
        }
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/check-product-by-smid/{id}/{slug}/{brand}', name: 'find_product_by_smid', methods: ['GET'])]
    public function checkProductBySlugIdBrand(int $id, string $slug, int $brand): Response
    {
        $product = $this->entityManager->getRepository(Product::class)->checkProductBySlugIdBrand($id, $slug, $brand);
        $prod = json_decode($product, true);

        if (!$prod) {
            return $this->json([
                'message' => "Not Found",
            ]);
        } else {
            return $this->json([
                'message' => "Found",
            ]);
        }
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/check-product-by-smcid/{id}/{slug}/{brand}/{categorie}', name: 'find_product_by_smcid', methods: ['GET'])]
    public function checkProductBySlugIdBrandCategorie(int $id, string $slug, int $brand, int $categorie): Response
    {
        $product = $this->entityManager->getRepository(Product::class)->checkProductBySlugIdBrandCategorie($id, $slug, $brand, $categorie);
        $prod = json_decode($product, true);

        if (!$prod) {
            return $this->json([
                'message' => "Not Found",
            ]);
        } else {
            return $this->json([
                'message' => "Found",
            ]);
        }
    }



    #[Route('api/products-by-ids', name: 'products_by_ids', methods: ['POST'])]
    public function getProductsByIds(Request $request): Response
    {
        $content = $request->getContent();
        $data = json_decode($content, true);

        if (!is_array($data) || empty($data)) {
            throw new BadRequestHttpException('Invalid JSON data');
        }

        $productIds = array_map('intval', $data);

        $products = $this->entityManager->getRepository(Product::class)->findBy(['id' => $productIds]);

        return $this->json($products);
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/update-product-disponibilite', name: 'update_product_disponibilite', methods: ['POST'])]
    public function updateDisponibilite(Request $request): Response
    {
        $id = $request->request->get('id');
        $disponibilite = $request->request->get('disponibilite');

        $products = $this->entityManager->getRepository(Product::class)->updateDisponibilite($id, $disponibilite);

        return $this->json($products);
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/update-product-bestseller', name: 'update_product_bestseller', methods: ['POST'])]
    public function updateBestseller(Request $request): Response
    {
        $id = $request->request->get('id');
        $bestseller = $request->request->get('bestseller');

        $products = $this->entityManager->getRepository(Product::class)->updateBestseller($id, $bestseller);

        return $this->json($products);
    }

    #[Route('api/products-all', name: 'products_all', methods: ['GET'])]
    public function findAllProducts(): Response
    {
        $data = $this->entityManager->getRepository(Product::class)->findAllProducts();
        $products = json_decode($data);
        return $this->json($products);
    }


    #[Route('api/admin/products/update-full-title/fr', name: 'update_full_title_fr', methods: ['POST'])]
    public function updateFullTitleToFrench(ProductService $productService): JsonResponse
    {
        $productService->updateFullTitleToFrench();

        return new JsonResponse(['message' => 'Full titles updated to French successfully']);
    }

    #[Route('api/admin/products/update-full-title/all-languages', name: 'update_full_title_all_languages', methods: ['POST'])]
    public function updateFullTitleAllLanguages(ProductService $productService): JsonResponse
    {
        $productService->updateFullTitleForAllLanguages();

        return new JsonResponse(['message' => 'Full titles updated for all languages']);
    }
}
