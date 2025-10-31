<?php

namespace App\Services;

use App\Entity\ExcludedIngredient;
use App\Entity\Product;
use App\Entity\ProductAttribute;
use App\Entity\ProductImages;
use App\Entity\ProductPrice;
use App\Entity\ProductTranslate;
use App\Enum\ProductType;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Helpers\Helpers;
use App\Repository\ProductAttributeRepository;
use App\Repository\ProductImagesRepository;
use App\Repository\ProductPriceRepository;
use App\Repository\ProductRepository;
use App\Repository\ProductTranslateRepository;
use DateTimeImmutable;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ProductService extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private GlobalService $globalService,
        private DenormalizerInterface $denormalizer,
        private ProductImagesRepository $productImagesRepository,
        private ProductRepository $productRepository,
        private ProductTranslateRepository $productTranslateRepository,
        private ProductAttributeRepository $productAttributeRepository,
        private ProductPriceRepository $productPriceRepository,
        private ValidatorInterface $validator
    ) {}

    private function convertDataTypes(array $data): array
    {
        if (isset($data['stock'])) {
            $data['stock'] = (int)$data['stock'];
        }
        if (isset($data['disponibilite'])) {
            $data['disponibilite'] = (bool)$data['disponibilite'];
        }

        if (isset($data['productPrices'])) {
            foreach ($data['productPrices'] as &$prices) {
                $prices['price'] = (float)$prices['price'];
            }
        }

        return $data;
    }

    //% --------------------------------
    //% - Handle ProductPrice
    //% --------------------------------
    private function handleProductPrice(Product $product, array $pricesData, bool $isUpdate = false): void
    {
        foreach ($pricesData as $index => $priceData) {
            $productPrice = null;

            if ($isUpdate && isset($priceData['id'])) {
                $productPrice = $this->productPriceRepository->find($priceData['id']);
                if (!$productPrice) {
                    throw new Exception("ProductPrice with ID {$priceData['id']} not found");
                }
            } else {
                $productPrice = new ProductPrice();
                $productPrice->setProduct($product);
            }

            // Update or persist ProductPrice entity
            $this->globalService->UpdateEntityDenormalizer($productPrice, $priceData, ProductPrice::class);

            // ✅ Run validation before persisting
            $errors = $this->validator->validate($productPrice);
            if (count($errors) > 0) {
                throw new Exception((string) $errors);
            }

            $this->entityManager->persist($productPrice);
        }
    }

    //% --------------------------------
    //% - Handle ExcludedIngredient
    //% --------------------------------
    private function handleExcludedIngredients(Product $product, array $ingredients): void
    {
        // Clear existing (safe even if empty)
        $product->getExcludedIngredients()->clear();

        foreach ($ingredients as $ingredient) {

            $ingredient = $this->entityManager->getRepository(ExcludedIngredient::class)->find(Helpers::extractIdFromApiUrl($ingredient));
            // dd($ingredient);
            if ($ingredient) {
                $product->addExcludedIngredient($ingredient);
            }
        }
    }

    //% --------------------------------
    //% - Handle ProductImages
    //% --------------------------------
    private function handleProductImages(ProductTranslate $productTranslate, array $imagesData = [], array $imagesFiles = [], bool $isUpdate = false): void
    {
        if ($isUpdate) {
            // dd($imagesData);

            // Update existing ProductImages
            foreach ($imagesData as $imageData) {
                // dd($imageData);

                if (!$imageData instanceof UploadedFile) {
                    if (isset($imageData['id'])) {
                        $productImage = $this->productImagesRepository->find($imageData['id']);

                        if ($productImage) {
                            $imageFile = $imageData['image'];
                            if ($imageFile instanceof UploadedFile) {
                                $productImage->setProductTranslate($productTranslate);
                                $productImage->setImageFile($imageFile);
                            }
                        } else {
                            throw new Exception("ProductImage with ID {$imageData['id']} not found");
                        }
                    }

                    $productImage->setUpdatedAt(new DateTimeImmutable());
                    $this->entityManager->persist($productImage);
                }
            }
        }


        // dd($imagesFiles);
        // Handle adding new ProductImages
        foreach ($imagesFiles as $imageFile) {
            if (!$imageFile instanceof UploadedFile) {
                continue;
            }

            $productImage = new ProductImages();
            $productImage->setProductTranslate($productTranslate);
            $productImage->setImageFile($imageFile);

            $this->entityManager->persist($productImage);
        }
    }

    //% --------------------------------
    //% - Handle ProductTranslates
    //% --------------------------------
    private function handleProductTranslates(Product $product, array $translatesData, array $files = [], bool $isUpdate = false): void
    {
        foreach ($translatesData as $index => $translateData) {
            $productTranslate = null;

            if ($isUpdate && isset($translateData['id'])) {
                // Fetch existing ProductTranslate for update
                $productTranslate = $this->productTranslateRepository->find($translateData['id']);
                if (!$productTranslate) {
                    throw new Exception("ProductTranslate with ID {$translateData['id']} not found");
                }
            } else {
                // Create new ProductTranslate and add it to the product's collection
                $productTranslate = new ProductTranslate();
                $productTranslate->setProduct($product);
                // Ensure the product's collection is updated
                $product->addProductTranslates($productTranslate);
            }

            // Remove 'image' and 'productImages' from data to prevent serialization issues
            $productImagesData = $translateData['productImages'] ?? [];
            unset($translateData['image'], $translateData['productImages']);

            // Update or persist ProductTranslate entity
            $this->globalService->UpdateEntityDenormalizer($productTranslate, $translateData, ProductTranslate::class);

            // Handle image file for ProductTranslate
            $fileData = $files[$index] ?? [];
            if (isset($fileData['image']) && $fileData['image'] instanceof UploadedFile) {
                $productTranslate->setImageFile($fileData['image']);
            }

            if (isset($fileData['banner']) && $fileData['banner'] instanceof UploadedFile) {
                $productTranslate->setBannerFile($fileData['banner']);
            }

            // Handle ProductImages related to ProductTranslate
            $productImagesFiles = $fileData['productImages'] ?? [];
            $this->handleProductImages($productTranslate, $productImagesData, $productImagesFiles, $isUpdate);

            $productTranslate->setUpdatedAt(new DateTimeImmutable());
            $this->entityManager->persist($productTranslate);
        }
    }

    //% --------------------------------
    //% - Handle ProductAttributes
    //% --------------------------------
    private function handleProductAttributes(Product $product, array $attributesData, bool $isUpdate = false): void
    {
        foreach ($attributesData as $attributeData) {
            $productAttribute = null;

            if ($isUpdate && isset($attributeData['id'])) {
                $productAttribute = $this->productAttributeRepository->find($attributeData['id']);
                if (!$productAttribute) {
                    throw new Exception("ProductAttribute with ID {$attributeData['id']} not found");
                }
            } else {
                $productAttribute = new ProductAttribute();
                $productAttribute->setProduct($product);
            }

            $this->globalService->UpdateEntityDenormalizer($productAttribute, $attributeData, ProductAttribute::class);

            $this->entityManager->persist($productAttribute);
        }
    }

    //% --------------------------------
    //% - Generate Full Title
    //% --------------------------------
    private function generateFullTitle(Product $product, string $languageCode = 'en'): string
    {
        $labels = [];
        $currentProduct = $product;

        // Traverse up the parent chain to collect labels
        while ($currentProduct !== null) {
            $label = $this->getLabelForProduct($currentProduct, null, $languageCode);
            if ($label !== '') {
                array_unshift($labels, $label);
            }
            $currentProduct = $currentProduct->getParent();
        }

        return implode(' ', $labels);
    }

    //% --------------------------------
    //% - Get Label for Product
    //% --------------------------------
    private function getLabelForProduct(Product $product, ?int $languageId, ?string $languageCode): string
    {
        $productTranslates = $product->getProductTranslates();
        // dd($productTranslates);
        // Ensure the collection is initialized (if needed)
        // $this->entityManager->initializeObject($productTranslates);

        $filteredTranslates = $productTranslates->filter(function ($translate) use ($languageId, $languageCode) {
            $language = $translate->getLanguage();
            if ($languageId) {
                return $language->getId() == $languageId;
            } elseif ($languageCode) {
                return $language->getCode() == $languageCode;
            }
            return false;
        });

        // Fallback to 'en'
        if ($filteredTranslates->isEmpty()) {
            $filteredTranslates = $productTranslates->filter(function ($translate) {
                return $translate->getLanguage()->getCode() == 'en';
            });
        }

        if (!$filteredTranslates->isEmpty()) {
            return $filteredTranslates->first()->getTitle();
        }

        return '';
    }

    //% --------------------------------
    //% - Create Product
    //% --------------------------------
    public function createProduct(Request $request): Product
    {
        if ($request->getMethod() !== 'POST') {
            throw new Exception("Invalid request method");
        }

        $allParts = $request->request->all();
        $allParts = $this->convertDataTypes($allParts);
        $productTranslatesData = $allParts['productTranslates'] ?? [];
        $productPricesData = $allParts['productPrices'] ?? [];
        $productAttributesData = $allParts['productAttributes'] ?? [];
        $excludedIngredientsData = $allParts['excludedIngredients'] ?? [];
        $pparent = $allParts['parent'] ?? null;

        unset($allParts['productTranslates'], $allParts['productPrices'], $allParts['productAttributes'], $allParts['parent'], $allParts['excludedIngredients']);

        $product = $this->globalService->PersistEntityDenormalizer($allParts, Product::class);

        if ($pparent) {
            $parent = $this->entityManager->getRepository(Product::class)->find($pparent);
            if ($parent) {
                $product->setParent($parent);
            } else {
                throw new Exception("Parent not found");
            }
        }

        if ($pparent) {
            if ($productPricesData) {
                $product->setType(ProductType::FINAL);
            } else {
                $product->setType(ProductType::VARIANT);
            }
        } else {
            if ($productPricesData) {
                $product->setType(ProductType::FINAL);
            } else {
                $product->setType(ProductType::PARENT);
            }
        }

        if ($productPricesData) {
            $product->setType(ProductType::FINAL);
        }

        $this->entityManager->persist($product);

        // Process translations, prices and attributes
        $this->handleProductTranslates(
            $product,
            $productTranslatesData,
            $request->files->get('productTranslates') ?? []
        );
        $this->handleProductPrice($product, $productPricesData);
        $this->handleProductAttributes($product, $productAttributesData);
        $this->handleExcludedIngredients($product, $excludedIngredientsData ?? []);

        // Generate and set fullTitle.
        // (We use the language code from the first translation if available.)
        $languageCode = $productTranslatesData[0]['language']['code'] ?? 'en';
        $fullTitle = $this->generateFullTitle($product, $languageCode);
        // dd($fullTitle);
        $product->setFullTitle($fullTitle);

        $this->entityManager->flush();

        return $product;
    }

    //% --------------------------------
    //% - Update Product
    //% --------------------------------
    public function updateProduct(Request $request, int $productId): Product
    {
        if ($request->getMethod() !== 'PUT') {
            throw new Exception("Invalid request method");
        }

        $product = $this->productRepository->find($productId);
        if (!$product) {
            throw new Exception("Product not found");
        }

        $allParts = Helpers::parseMultipartFormData($request);
        $allParts = $this->convertDataTypes($allParts);
        $productTranslatesData = $allParts['productTranslates'] ?? [];
        $productPricesData = $allParts['productPrices'] ?? [];
        $excludedIngredientsData = $allParts['excludedIngredients'] ?? [];

        unset($allParts['productTranslates'], $allParts['productPrices'], $allParts['productImages'], $allParts['image']);

        $this->globalService->UpdateEntityDenormalizer($product, $allParts, Product::class);

        // Generate and set fullTitle.
        $languageCode = $productTranslatesData[0]['language']['code'] ?? 'en';
        $fullTitle = $this->generateFullTitle($product, $languageCode);
        $product->setFullTitle($fullTitle);

        $this->handleProductTranslates(
            $product,
            $productTranslatesData,
            $productTranslatesData ?? [],
            true
        );
        $this->handleProductPrice(
            $product,
            $productPricesData,
            true
        );

        $this->handleExcludedIngredients($product, $excludedIngredientsData ?? []);

        $product->setUpdatedAt(new DateTimeImmutable());
        $this->entityManager->flush();

        return $product;
    }

    public function handleProductPosition(array $positionsData): void
    {
        foreach ($positionsData as $positionData) {
            if (!isset($positionData['id'], $positionData['position'])) {
                throw new Exception("Invalid data format. Each item must contain 'id' and 'position'.");
            }

            $product = $this->entityManager->getRepository(Product::class)->find($positionData['id']);

            if (!$product) {
                throw new Exception("Product with ID {$positionData['id']} not found.");
            }

            $product->setPosition((int) $positionData['position']);
            $this->entityManager->persist($product);
        }

        $this->entityManager->flush();
    }

    public function updateFullTitleToFrench(): void
    {
        $products = $this->productRepository->findAll();

        foreach ($products as $product) {
            $fullTitle = $this->generateFullTitle($product, 'fr');
            $product->setFullTitle($fullTitle);
            $product->setUpdatedAt(new \DateTimeImmutable());
            $this->entityManager->persist($product);
        }

        $this->entityManager->flush();
    }

    public function updateFullTitleForAllLanguages(): void
    {
        $products = $this->productRepository->findAll();

        foreach ($products as $product) {
            foreach ($product->getProductTranslates() as $translate) {
                $language = $translate->getLanguage();
                if (!$language || !$language->getCode()) {
                    continue;
                }

                $languageCode = $language->getCode();
                $fullTitle = $this->generateFullTitle($product, $languageCode);
                $translate->setFullTitle($fullTitle);
                $translate->setUpdatedAt(new \DateTimeImmutable());
                $this->entityManager->persist($translate);
            }

            $product->setUpdatedAt(new \DateTimeImmutable());
            $this->entityManager->persist($product);
        }

        $this->entityManager->flush();
    }
}
