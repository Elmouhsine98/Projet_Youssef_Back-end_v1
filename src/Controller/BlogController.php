<?php

namespace App\Controller;

use App\Services\BlogService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class BlogController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private BlogService $blogService
    ) {}


    public function __invoke(Request $request): Response
    {
        try {
            $this->blogService->createBlog($request);
            return new Response('Blog added successfully', Response::HTTP_CREATED);
        } catch (Exception $e) {
            return new Response('Error: ' . $e->getMessage(), Response::HTTP_BAD_REQUEST);
        }
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/blog/update/{id}', name: 'update_blog', methods: ['PUT'])]
    public function updateBlog(Request $request, $id): Response
    {
        try {
            $this->blogService->updateBlog($request, $id);
            return new Response('Blog updated successfully', Response::HTTP_OK);
        } catch (Exception $e) {
            return new Response('Error: ' . $e->getMessage(), Response::HTTP_BAD_REQUEST);
        }
    }
}
