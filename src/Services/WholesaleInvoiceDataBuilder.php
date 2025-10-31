<?php

namespace App\Services;

use App\Entity\Wholesale;
use App\Entity\WholesaleProduct;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class WholesaleInvoiceDataBuilder
{

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function build(Request $request, int $id, string $countryCode): array|JsonResponse
    {
        // 🔸 Récupérer l'entité Wholesale à partir de l'id
        $wholesale = $this->entityManager->getRepository(Wholesale::class)->find($id);

        if (!$wholesale) {
            return new JsonResponse(['error' => 'Wholesale not found'], 404);
        }

        // 🔸 Récupérer tous les produits liés à ce wholesale
        $wholesaleProducts = $this->entityManager
            ->getRepository(WholesaleProduct::class)
            ->findBy([], ['id' => 'ASC']);

        $dataFr = [];
        $dataEn = [];

        foreach ($wholesaleProducts as $wp) {
            $product = $wp->getProduct();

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

            $quantitiesForCountry = function ($countryCode) use ($wp) {
                $result = [];
                foreach ($wp->getWholesaleQuantities() as $quantity) {
                    foreach ($quantity->getWholesalePrices() as $price) {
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
            'wholesale' => $wholesale,
            'dataFr' => $dataFr,
            'dataEn' => $dataEn,
            'countryCode' => $countryCode,
        ];
    }
}
