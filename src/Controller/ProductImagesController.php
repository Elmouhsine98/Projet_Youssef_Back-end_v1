<?php

namespace App\Controller;

use App\Entity\ProductImages;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ProductImagesController extends AbstractController
{
    public function __construct(protected EntityManagerInterface $entityManager)
    {
        $entityManager = $this->entityManager;
    }


    public function updateProductImages(Request $request): Response
    {
        $productImage = $this->entityManager->getRepository(ProductImages::class)->find($request->attributes->get('id'));

        $uploadedFile = $request->files->get('newMultiImage');
        if ($uploadedFile) {
            $productImage->setImageFile($uploadedFile);
        }


        $this->entityManager->flush();

        return $this->json($productImage);
    }
}
