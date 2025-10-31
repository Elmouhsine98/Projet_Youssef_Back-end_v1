<?php

namespace App\Services;

use App\Entity\Category;
use App\Entity\CategoryTranslate;
use App\Helpers\Helpers;
use App\Repository\CategoryTranslateRepository;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use DateTimeImmutable;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

class CategoryService extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private GlobalService $globalService,
        private DenormalizerInterface $denormalizer,
        private CategoryTranslateRepository $categoryTranslateRepository,
    ) {}

    private function convertDataTypes(array $data): array
    {
        return $data;
    }

    //%% --------------------------------
    //%% - Handle categoryTranslates
    //%% --------------------------------
    private function handlecategoryTranslates(Category $category, array $translatesData, bool $isUpdate = false): void
    {
        foreach ($translatesData as $index => $translateData) {
            $categoryTranslate = null;

            if ($isUpdate && isset($translateData['id'])) {
                //° Fetch existing categoryTranslate for update
                $categoryTranslate = $this->categoryTranslateRepository->find($translateData['id']);
                if (!$categoryTranslate) {
                    throw new Exception("categoryTranslate with ID {$translateData['id']} not found");
                }
            } else {
                //° Create new categoryTranslate
                $categoryTranslate = new categoryTranslate();
                $categoryTranslate->setcategory($category);
            }

            //° Update or persist categoryTranslate entity
            $this->globalService->UpdateEntityDenormalizer($categoryTranslate, $translateData, categoryTranslate::class);

            $this->entityManager->persist($categoryTranslate);
        }
    }

    //% --------------------------------
    //% - Create Category
    //% --------------------------------
    public function createCategory(Request $request): Category
    {
        if ($request->getMethod() == 'POST') {
            $category = new Category();
            $allParts = $request->request->all();
            $imageFile = $request->files->get("image");
            $bannerFile = $request->files->get("banner");
            $categoryTranslatesData = $allParts['categoryTranslates'] ?? [];
            $parent = $allParts['parent'] ?? [];

            unset($allParts['image'], $allParts['banner'], $allParts['categoryTranslates'], $allParts['parent']);

            if (!$imageFile || !$bannerFile) {
                throw new Exception("No image provided");
            }

            $category = $this->globalService->PersistEntityDenormalizer($allParts, Category::class);

            $category->setImageFile($imageFile);
            $category->setBannerFile($bannerFile);

            if ($parent) {
                $parentCategory = $this->entityManager->getRepository(Category::class)->find($parent);
                if ($parentCategory) {
                    $category->setParent($parentCategory);
                } else {
                    throw new Exception("Parent category not found");
                }
            }

            $this->handleCategoryTranslates(
                $category,
                $categoryTranslatesData
            );

            $this->entityManager->persist($category);
            $this->entityManager->flush();

            return $category;
        }

        throw new Exception("Invalid request method");
    }

    //% --------------------------------
    //% - Update Category
    //% --------------------------------
    public function updateCategory(Request $request, int $categoryId): Category
    {
        $content = $request->getContent();

        if (empty($content)) {
            throw new Exception("Request is empty");
        }

        if ($request->getMethod() == 'PUT') {
            $category = $this->entityManager->getRepository(Category::class)->find($categoryId);

            if (!$category) {
                throw new Exception("Category not found");
            }

            $allParts = Helpers::parseMultipartFormData($request);

            $imageFile = $allParts['image'] ?? null;
            $bannerFile = $allParts['banner'] ?? null;
            $categoryTranslatesData = $allParts['categoryTranslates'] ?? [];

            unset($allParts['image'], $allParts['banner'], $allParts['categoryTranslates']);

            $this->globalService->UpdateEntityDenormalizer($category, $allParts, Category::class);

            if ($imageFile) {
                $category->setImageFile($imageFile);
            }
            if ($bannerFile) {
                $category->setBannerFile($bannerFile);
            }

            if (!empty($allParts['parent'])) {
                $parentCategory = $this->entityManager->getRepository(Category::class)->find($allParts['parent']);
                if ($parentCategory) {
                    $category->setParent($parentCategory);
                } else {
                    throw new Exception("Parent category not found");
                }
            }

            $this->handleCategoryTranslates(
                $category,
                $categoryTranslatesData,
                true
            );

            $category->setUpdatedAt(new DateTimeImmutable());
            $this->entityManager->flush();

            return $category;
        }

        throw new Exception("Invalid request method or request data");
    }
}
