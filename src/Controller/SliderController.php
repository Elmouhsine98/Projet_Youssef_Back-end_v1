<?php

namespace App\Controller;

use App\Services\SliderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Doctrine\ORM\EntityManagerInterface;
use Exception;

class SliderController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private SliderService $sliderService
    ) {}

    public function __invoke(Request $request): Response
    {
        try {
            $this->sliderService->addSlider($request);
            return new Response('Slider Added successfully', Response::HTTP_CREATED);
        } catch (Exception $e) {
            return new Response('Error: ' . $e->getMessage(), Response::HTTP_BAD_REQUEST);
        }
    }

    public function __invokePUT(Request $request, $id): Response
    {
        try {
            $this->sliderService->updateSlider($id, $request);
            return new Response('Slider updated successfully', Response::HTTP_OK);
        } catch (Exception $e) {
            return new Response('Error: ' . $e->getMessage(), Response::HTTP_BAD_REQUEST);
        }
    }
}
