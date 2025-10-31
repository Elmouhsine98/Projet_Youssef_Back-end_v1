<?php

namespace App\Services;

use App\Entity\Blog;
use App\Entity\BlogImages;
use App\Entity\BlogTranslate;
use App\Helpers\Helpers;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use DateTimeImmutable;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class BlogService extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private GlobalService $globalService,
        private DenormalizerInterface $denormalizer
    ) {}


    //% --------------------------------
    //% - Handle BlogImages
    //% --------------------------------
    private function handleBlogImages(BlogTranslate $blogTranslate, array $imagesData = [], array $imagesFiles = [], bool $isUpdate = false): void
    {
        if ($isUpdate) {
            //% Update existing BlogImages
            foreach ($imagesData as $imageData) {
                if (!isset($imageData['id'])) {
                    //% If a new image file is provided, update it
                    if (isset($imageData['image'])) {
                        $blogImage = new BlogImages();
                        $imageFile = $imageData['image'];
                        if ($imageFile instanceof UploadedFile) {
                            $blogImage->setBlogTranslate($blogTranslate);
                            $blogImage->setImageFile($imageFile);
                        }
                    }
                } else {
                    $blogImage = $this->entityManager->getRepository(BlogImages::class)->find($imageData['id']);

                    if (!$imageData) {
                        throw new Exception("blogImage with ID {$imageData['id']} not found");
                    }
                }

                $blogImage->setUpdatedAt(new DateTimeImmutable());
                $this->entityManager->persist($blogImage);
            }
        }

        //% Handle adding new BlogImages
        foreach ($imagesFiles as $imageFile) {
            if (!$imageFile instanceof UploadedFile) {
                continue;
            }

            $blogImage = new BlogImages();
            $blogImage->setBlogTranslate($blogTranslate);
            $blogImage->setImageFile($imageFile);

            $this->entityManager->persist($blogImage);
        }
    }

    //% --------------------------------
    //% - Handle BlogTranslates
    //% --------------------------------
    private function handleBlogTranslates(Blog $blog, array $translatesData, array $files = [], bool $isUpdate = false): void
    {
        foreach ($translatesData as $index => $translateData) {
            $blogTranslate = null;

            if ($isUpdate && isset($translateData['id'])) {
                //% Fetch existing BlogTranslate for update
                $blogTranslate = $this->entityManager->getRepository(BlogTranslate::class)->find($translateData['id']);
                if (!$blogTranslate) {
                    throw new Exception("BlogTranslate with ID {$translateData['id']} not found");
                }
            } else {
                //% Create new BlogTranslate
                $blogTranslate = new BlogTranslate();
                $blogTranslate->setBlog($blog);
            }

            //% Remove 'image' from data to prevent serialization issues
            $blogImagesData = $translateData['blogImages'] ?? [];

            unset($translateData['image'], $translateData['blogImages']);

            //% Update or persist BlogTranslate entity
            $this->globalService->UpdateEntityDenormalizer($blogTranslate, $translateData, BlogTranslate::class);

            //% Handle image file for BlogTranslate
            $fileData = $files[$index] ?? [];
            if (isset($fileData['image']) && $fileData['image'] instanceof UploadedFile) {
                $blogTranslate->setImageFile($fileData['image']);
            }

            //% Handle BlogImages related to BlogTranslate
            $blogImagesFiles = $fileData['blogImages'] ?? [];
            $this->handleBlogImages($blogTranslate, $blogImagesData, $blogImagesFiles, $isUpdate);
            //% $this->handleBlogImages($blogTranslate, $blogImagesData, $blogImagesFiles, $isUpdate);

            // $blogTranslate->setUpdatedAt(new DateTimeImmutable());
            $this->entityManager->persist($blogTranslate);
        }
    }

    //% --------------------------------
    //% - Create Blog
    //% --------------------------------
    public function createBlog(Request $request): Blog
    {
        if ($request->getMethod() !== 'POST') {
            throw new Exception("Invalid request method");
        }

        $allParts = $request->request->all();
        $blogTranslatesData = $allParts['blogTranslates'] ?? [];

        unset($allParts['blogTranslates'], $allParts['blogAttributes'], $allParts['parent']);

        $blog = $this->globalService->PersistEntityDenormalizer($allParts, Blog::class);

        $this->entityManager->persist($blog);

        $this->handleBlogTranslates($blog, $blogTranslatesData, $request->files->get('blogTranslates') ?? []);

        $this->entityManager->flush();

        return $blog;
    }

    //% --------------------------------
    //% - Update Blog
    //% --------------------------------
    public function updateBlog(Request $request, int $blogId): Blog
    {
        if ($request->getMethod() !== 'PUT') {
            throw new Exception("Invalid request method");
        }

        $blog = $this->entityManager->getRepository(Blog::class)->find($blogId);
        if (!$blog) {
            throw new Exception("Blog not found");
        }

        $allParts = Helpers::parseMultipartFormData($request);
        $blogTranslatesData = $allParts['blogTranslates'] ?? [];

        unset($allParts['blogTranslates'], $allParts['blogImages'], $allParts['image']);

        $this->globalService->UpdateEntityDenormalizer($blog, $allParts, Blog::class);

        $this->handleBlogTranslates(
            $blog,
            $blogTranslatesData,
            $blogTranslatesData ?? [],
            true
        );

        $this->entityManager->flush();

        return $blog;
    }
}
