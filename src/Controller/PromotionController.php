<?php

namespace App\Controller;

use App\Entity\Promotion;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\ORM\EntityManagerInterface;

class PromotionController extends AbstractController
{
    public function __construct(protected EntityManagerInterface $entityManager)
    {
        $entityManager = $this->entityManager;
    }


    #[Route('api/promotion-discount/product_id/{productId}', name: 'promotion_discount', methods: ['GET'])]
    public function findDiscountByProductId($productId): Response
    {
        $promotionDiscount = $this->entityManager->getRepository(Promotion::class)->findDiscountByProductId($productId);

        return $this->json([
            'discount' => $promotionDiscount,
        ]);
    }

    #[Route('api/products-with-promotions', name: 'products_with_promotions', methods: ['GET'])]
    public function getProductIdsWithActivePromotions(): Response
    {
        $productIdsWithPromotions = $this->entityManager->getRepository(Promotion::class)->findProductIdsWithActivePromotions();

        return $this->json([
            'productIds' => $productIdsWithPromotions,
        ]);
    }
}
