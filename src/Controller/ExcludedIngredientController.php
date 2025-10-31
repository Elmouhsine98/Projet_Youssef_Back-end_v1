<?php

namespace App\Controller;

use App\Services\ExcludedIngredientService;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ExcludedIngredientController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ExcludedIngredientService $excludedIngredientService
    ) {}


    public function __invoke(Request $request): Response
    {
        try {
            $this->excludedIngredientService->createExcludedIngredient($request);
            return new Response('ExcludedIngredient added successfully', Response::HTTP_CREATED);
        } catch (Exception $e) {
            return new Response('Error: ' . $e->getMessage(), Response::HTTP_BAD_REQUEST);
        }
    }

    public function __invokePUT(Request $request, $id): Response
    {
        try {
            $this->excludedIngredientService->updateExcludedIngredient($request, $id);
            return new Response('ExcludedIngredient updated successfully', Response::HTTP_OK);
        } catch (Exception $e) {
            return new Response('Error: ' . $e->getMessage(), Response::HTTP_BAD_REQUEST);
        }
    }
}
