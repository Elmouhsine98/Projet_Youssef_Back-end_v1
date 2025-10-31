<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\SpecialOffer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class SpecialOfferController extends AbstractController
{
    public function __construct(protected EntityManagerInterface $entityManager)
    {
        $entityManager = $this->entityManager;
    }


    public function __invoke(Request $request): SpecialOffer
    {
        $offer = new SpecialOffer();

        $uploadedFile = $request->files->get('imageFile');
        $productId = $request->request->get('product');
        $offer->setImageFile($uploadedFile);
        $offer->setTitle($request->request->get('title'));
        $offer->setSlug($this->entityManager->getRepository(Product::class)->find($productId)->getSlug());

        $product = $this->entityManager->getRepository(Product::class)->find($productId);
        $offer->setProduct($product);

        $offer->setCreatedAt(new \DateTimeImmutable());

        return $offer;
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/update-special-offer/{id}', name: 'update_special_offer', methods: ['POST'])]
    public function update(Request $request): Response
    {
        $offer = $this->entityManager->getRepository(SpecialOffer::class)->find($request->attributes->get('id'));

        $uploadedFile = $request->files->get('imageFile');
        if ($uploadedFile) {
            $offer->setImageFile($uploadedFile);
        }

        $title = $request->request->get('title');
        if ($title) {
            $offer->setTitle($title);
        }

        $productId = $request->request->get('product');
        if ($productId) {
            $product = $this->entityManager->getRepository(Product::class)->find($productId);
            $offer->setProduct($product);
            $offer->setSlug($this->entityManager->getRepository(Product::class)->find($productId)->getSlug());
        }

        $offer->setUpdatedAt(new \DateTimeImmutable());

        $this->entityManager->flush();

        return $this->json($offer);
    }
}
