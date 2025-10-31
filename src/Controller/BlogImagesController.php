<?php

namespace App\Controller;

use App\Entity\BlogImages;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class BlogImagesController extends AbstractController
{
    public function __construct(protected EntityManagerInterface $entityManager)
    {
        $entityManager = $this->entityManager;
    }


    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/update-blog-images/{id}', name: 'update_blog_images', methods: ['POST'])]
    public function updateblog(Request $request): Response
    {
        $blogImage = $this->entityManager->getRepository(BlogImages::class)->find($request->attributes->get('id'));

        $uploadedFile = $request->files->get('newMultiImage');
        if ($uploadedFile) {
            $blogImage->setImageFile($uploadedFile);
        }

        $this->entityManager->flush();
        return $this->json($blogImage);
    }
}
