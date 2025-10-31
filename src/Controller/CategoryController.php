<?php

namespace App\Controller;

use App\Entity\Category;
use App\Services\CategoryService;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class CategoryController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CategoryService $categoryService
    ) {}

    public function __invoke(Request $request): Response
    {
        try {
            $this->categoryService->createCategory($request);
            return new Response('Category added successfully', Response::HTTP_CREATED);
        } catch (Exception $e) {
            return new Response('Error: ' . $e->getMessage(), Response::HTTP_BAD_REQUEST);
        }
    }

    //#[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    // #[Route('api/category/update/{id}', name: 'update_category', methods: ['PUT'])]
    public function __invokePUT(Request $request, $id): Response
    {
        try {
            $this->categoryService->updateCategory($request, $id);
            return new Response('Category updated successfully', Response::HTTP_OK);
        } catch (Exception $e) {
            return new Response('Error: ' . $e->getMessage(), Response::HTTP_BAD_REQUEST);
        }
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/update-subcategorie/{id}', name: 'update_subcategorie', methods: ['POST'])]
    public function updateSub(Request $request, $id): Response
    {
        $categorie = $this->entityManager->getRepository(Category::class)->find($id);

        $uploadedFile = $request->files->get('imageFile');
        if ($uploadedFile) {
            $categorie->setImageFile($uploadedFile);
        }

        $slug = $request->request->get('slug');
        if ($slug) {
            $categorie->setSlug($slug);
        }

        $title = $request->request->get('title');
        if ($title) {
            $categorie->setTitle($title);
        }

        $description = $request->request->get('description');
        if ($description) {
            $categorie->setDescription($description);
        }

        $parentId = $request->request->get('parent');
        $parent = $this->entityManager->getRepository(Category::class)->find($parentId);;
        $categorie->setParent($parent);

        $categorie->setUpdatedAt(new \DateTimeImmutable());

        $this->entityManager->flush();

        return $this->json($categorie);
    }

    #[Route('api/category/parents', name: 'parents_categories', methods: ['GET'])]
    public function findParentsCategories(): Response
    {
        $categoriesWithParent = $this->entityManager->getRepository(Category::class)->findParentsCategories();

        return $this->json(json_decode($categoriesWithParent));
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/check-categorie-by-parent/{slug}/{parent_id}', name: 'check_categorie_by_parent', methods: ['GET'])]
    public function checkCategorieBySlugAndParent(string $slug, int $parent_id)
    {
        $categorie = $this->entityManager->getRepository(Category::class)->checkCategorieBySlugAndParent($slug, $parent_id);

        $cat = json_decode($categorie, true);

        if (!$cat) {
            return $this->json([
                'message' => "Not Found",
            ]);
        } else {
            $cat['message'] = "Found";
        }

        return $this->json($cat);
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/check-subcategorie/{slug}', name: 'check_subcategorie', methods: ['GET'])]
    public function checkSubCategorieBySlug(string $slug)
    {
        $categorie = $this->entityManager->getRepository(Category::class)->checkSubCategorieBySlug($slug);

        $cat = json_decode($categorie, true);

        if (!$cat) {
            return $this->json([
                'message' => "Not Found",
            ]);
        } else {
            $cat['message'] = "Found";
        }

        return $this->json($cat);
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/check-categorie/{slug}', name: 'check_categorie', methods: ['GET'])]
    public function checkCategorieBySlug($slug)
    {
        $categorie = $this->entityManager->getRepository(Category::class)->checkCategorieBySlug($slug);

        $cat = json_decode($categorie, true);

        if (!$cat) {
            return $this->json([
                'message' => "Not Found",
            ]);
        } else {
            $cat['message'] = "Found";
        }

        return $this->json($cat);
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/find-sub-categories/{slug}', name: 'find_sub_categories', methods: ['GET'])]
    public function findSubCategories($slug): Response
    {
        $subCategories = $this->entityManager->getRepository(Category::class)->findSubCategories($slug);

        if (!$subCategories) {
            return $this->json([
                'message' => "Not Found",
            ]);
        } else {
            return $this->json([
                'subcategories' => $subCategories
            ]);
        }
    }
}
