<?php

namespace App\Services;

use App\Entity\Bulk;
use App\Entity\BulkProduct;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class BulkInvoiceDataBuilder
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function build(Request $request, int $id, string $countryCode): array|JsonResponse
    {
        // 🔸 Récupérer l'entité Bulk à partir de l'id
        $bulk = $this->entityManager->getRepository(Bulk::class)->find($id);

        if (!$bulk) {
            return new JsonResponse(['error' => 'Bulk not found'], 404);
        }

        // 🔸 Récupérer tous les produits liés à ce bulk
        $bulkProducts = $this->entityManager
            ->getRepository(BulkProduct::class)
            ->findBy([], ['id' => 'ASC']);

        $dataFr = [];
        $dataEn = [];

        foreach ($bulkProducts as $bp) {
            $product = $bp->getProduct();

            $frTranslate = null;
            $enTranslate = null;

            $this->entityManager->initializeObject($product->getProductTranslates());

            foreach ($product->getProductTranslates() as $translate) {
                if ($translate->getLanguage()->getCode() === 'fr') {
                    $frTranslate = $translate->getFullTitle();
                }
                if ($translate->getLanguage()->getCode() === 'en') {
                    $enTranslate = $translate->getFullTitle();
                }
            }

            $quantitiesForCountry = function ($countryCode) use ($bp) {
                $result = [];
                foreach ($bp->getBulkQuantities() as $quantity) {
                    foreach ($quantity->getBulkPrices() as $price) {
                        if ($price->getCountry()->getCode() === $countryCode) {
                            $result[] = [
                                'qte' => $quantity->getQte(),
                                'price' => $price->getPrice(),
                            ];
                            break;
                        }
                    }
                }
                return $result;
            };

            $countryCode = strtoupper($countryCode);

            $frItem = [
                'productTitle' => $frTranslate ?? $product->getFullTitle(),
                'quantities' => $quantitiesForCountry($countryCode),
            ];

            $enItem = [
                'productTitle' => $enTranslate ?? $product->getFullTitle(),
                'quantities' => $quantitiesForCountry($countryCode),
            ];

            $dataFr[] = $frItem;
            $dataEn[] = $enItem;
        }

        return [
            'bulk' => $bulk,
            'dataFr' => $dataFr,
            'dataEn' => $dataEn,
            'countryCode' => $countryCode,
        ];
    }
}
