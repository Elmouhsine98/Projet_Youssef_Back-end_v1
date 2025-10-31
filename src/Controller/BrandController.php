<?php

namespace App\Controller;

use App\Entity\Brand;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class BrandController extends AbstractController
{
    public function __construct(protected EntityManagerInterface $entityManager)
    {
        $entityManager = $this->entityManager;
    }


    public function __invoke(Request $request): Brand
    {
        $brand = new Brand();

        $uploadedLogo = $request->files->get('logoFile');
        if (!$uploadedLogo) {
            throw new BadRequestHttpException('logoFile is required');
        }

        $uploadedFile = $request->files->get('imageFile');
        if (!$uploadedFile) {
            throw new BadRequestHttpException('imageFile is required');
        }

        $title = $request->request->get('title');
        $brand->setTitle($title);

        $slug = $request->request->get('slug');
        $brand->setSlug($slug);

        $brand->setDescription($request->request->get('description'));
        $brand->setLogoFile($uploadedLogo);
        $brand->setImageFile($uploadedFile);
        $brand->setCreatedAt(new \DateTimeImmutable());
        $brand->setUpdatedAt(new \DateTimeImmutable());

        return $brand;
    }

    public function updateBrand(Request $request): Response
    {
        $brand = $this->entityManager->getRepository(Brand::class)->find($request->attributes->get('id'));

        $uploadedFile = $request->files->get('imageFile');
        if ($uploadedFile) {
            $brand->setImageFile($uploadedFile);
        }

        $uploadedLogo = $request->files->get('logoFile');
        if ($uploadedLogo) {
            $brand->setLogoFile($uploadedLogo);
        }

        $title = $request->request->get('title');
        if ($title) {
            $brand->setTitle($title);
        }

        $slug = $request->request->get('slug');
        if ($slug) {
            $brand->setSlug($slug);
        }

        $description = $request->request->get('description');
        if ($description) {
            $brand->setDescription($description);
        }

        $brand->setUpdatedAt(new \DateTimeImmutable());

        $this->entityManager->flush();

        return $this->json($brand);
    }


    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/check-brand-by-slug/{slug}', name: 'check_brand_by_slug', methods: ['GET'])]
    public function checkBrandBySlug(string $slug): Response
    {
        $brand = $this->entityManager->getRepository(Brand::class)->findBrandBySlug($slug);

        if (!$brand) {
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
    #[Route('api/check-brand-by-sid/{id}/{slug}', name: 'check_brand_by_sid', methods: ['GET'])]
    public function findBrandByIdSlug(int $id, string $slug): Response
    {
        $brand = $this->entityManager->getRepository(Brand::class)->findBrandByIdSlug($id, $slug);

        if (!$brand) {
            return $this->json([
                'message' => "Not Found",
            ]);
        } else {
            return $this->json([
                'message' => "Found",
            ]);
        }
    }
}
