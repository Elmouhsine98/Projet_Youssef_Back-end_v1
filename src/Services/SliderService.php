<?php

namespace App\Services;

use App\Entity\Slider;
use App\Entity\Product;
use App\Helpers\Helpers;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

class SliderService extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private GlobalService $globalService,
        private DenormalizerInterface $denormalizer,
    ) {}

    private function handleSliderImages(Slider $slider, ?UploadedFile $image): void
    {
        if ($image) {
            $slider->setImageFile($image);
            $this->entityManager->persist($slider);
        }
    }

    //% --------------------------------
    //% - New Slider
    //% --------------------------------
    public function addSlider(Request $request): Slider
    {
        $slider = new Slider();

        $data = $request->request->all();
        $image = $request->files->get("image");
        unset($data['image']);

        if (!$image) {
            throw new Exception("No image provided");
        }

        // $productId = $data['product'] ?? null;
        // $product = $this->entityManager->getRepository(Product::class)->find($productId);
        // if (!$product) {
        //     throw new Exception("Product not found");
        // }

        // $data['slug'] = $product->getSlug(); 

        $slider = $this->globalService->PersistEntityDenormalizer($data, Slider::class);
        // $slider->setProduct($product);

        $this->handleSliderImages($slider, $image);

        $this->entityManager->persist($slider);
        $this->entityManager->flush();

        return $slider;
    }

    //% --------------------------------
    //% - Update Slider
    //% --------------------------------
    public function updateSlider($sliderId, Request $request): Slider
    {
        $slider = $this->entityManager->getRepository(Slider::class)->find($sliderId);

        $data = Helpers::parseMultipartFormData($request);
        $image = $data['image'];
        unset($data['image']);

        if (!$slider) {
            throw new Exception("Slider not found");
        }

        // $productId = $data['product'] ?? null;
        // if ($productId) {
        //     $product = $this->entityManager->getRepository(Product::class)->find($productId);
        //     if ($product) {
        //         $slider->setProduct($product);
        //         $data['slug'] = $product->getSlug(); 
        //     }
        // }

        $this->globalService->UpdateEntityDenormalizer($slider, $data, Slider::class);

        $this->handleSliderImages($slider, $image);

        $this->entityManager->flush();

        return $slider;
    }
}
