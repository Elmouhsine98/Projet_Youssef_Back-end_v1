<?php

namespace App\Controller;

use App\Entity\Bulk;
use App\Entity\BulkProduct;
use App\Entity\Wholesale;
use App\Entity\WholesaleProduct;
use App\Repository\WholesaleProductRepository;
use App\Services\PublicUploaderService;
use App\Services\BulkProductInvoiceGeneratorService;
use App\Services\WholesaleProductInvoiceGeneratorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class B2BController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private WholesaleProductRepository $wholesaleProductRepository,
        private WholesaleProductInvoiceGeneratorService $wholesaleInvoiceGenerator,
        private PublicUploaderService $publicUploaderService,
        private BulkProductInvoiceGeneratorService $bulkInvoiceGenerator
    ) {}

    // #[Route('/api/wholesale/{id}/invoice', name: 'wholesale_invoice', methods: ['GET'])]
    public function generateWholesaleInvoice(int $id,  Request $request): Response
    {
        $countryCode = $request->query->get('countryCode', 'FR');
        $request->query->set('as_admin', 'true');

        // 🔸 Récupérer l'entité Wholesale à partir de l'id
        $wholesale = $this->entityManager->getRepository(Wholesale::class)->find($id);

        if (!$wholesale) {
            return $this->json(['error' => 'Wholesale not found'], 404);
        }

        // 🔸 Récupérer tous les produits liés à ce wholesale
        $wholesaleProducts = $this->entityManager->getRepository(WholesaleProduct::class)->findBy([], ['id' => 'ASC']);

        $dataFr = [];
        $dataEn = [];

        foreach ($wholesaleProducts as $wp) {
            $product = $wp->getProduct();

            // 🔹 Récupérer la traduction en fr
            $frTranslate = null;
            $enTranslate = null;

            $this->entityManager->initializeObject($product->getProductTranslates());

            // dd($product->getProductTranslates()[0]);
            foreach ($product->getProductTranslates() as $translate) {
                if ($translate->getLanguage()->getCode() === 'fr') {
                    $frTranslate = $translate->getFullTitle();
                }
                if ($translate->getLanguage()->getCode() === 'en') {
                    $enTranslate = $translate->getFullTitle();
                }
                // dd($enTranslate);
            }


            // 🔹 Récupérer les prix par paliers filtrés par pays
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

            $countryCode = strtoupper($countryCode); // Ensure uppercase (FR, MA)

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


        // dd($dataEn);


        $pdfContent = $this->wholesaleInvoiceGenerator->generateWholesaleProductInvoice($dataFr, $dataEn, $countryCode, $wholesale);

        $fileName = '/invoice_' . $wholesale->getReference() . '.pdf';
        $this->publicUploaderService->uploadTo('wholesaleInvoiceDir', $fileName, $pdfContent);


        return new Response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $wholesale->getReference() . '.pdf"'
        ]);
    }

    //%-----------------
    //% Bulk
    //%-----------------
    // #[Route('/api/bulk/{id}/invoice', name: 'bulk_invoice', methods: ['GET'])]
    public function generateBulkInvoice(int $id,  Request $request): Response
    {
        $countryCode = $request->query->get('countryCode', 'FR');
        $request->query->set('as_admin', 'true');

        // 🔸 Récupérer l'entité bulk à partir de l'id
        $bulk = $this->entityManager->getRepository(Bulk::class)->find($id);

        if (!$bulk) {
            return $this->json(['error' => 'bulk not found'], 404);
        }

        // 🔸 Récupérer tous les produits liés à ce bulk
        $bulkProducts = $this->entityManager->getRepository(BulkProduct::class)->findBy([], ['id' => 'ASC']);

        $dataFr = [];
        $dataEn = [];

        foreach ($bulkProducts as $wp) {
            $product = $wp->getProduct();

            $frTranslate = null;
            $enTranslate = null;

            $this->entityManager->initializeObject($product->getProductTranslates());

            foreach ($product->getProductTranslates() as $translate) {
                if ($translate->getLanguage()->getCode() === 'fr') {
                    $full = $translate->getFullTitle();
                    $title = $translate->getTitle();
                    $frTranslate = preg_replace('/\s*' . preg_quote($title, '/') . '$/u', '', $full);
                }
                if ($translate->getLanguage()->getCode() === 'en') {
                    $full = $translate->getFullTitle();
                    $title = $translate->getTitle();
                    $enTranslate = preg_replace('/\s*' . preg_quote($title, '/') . '$/u', '', $full);
                }
            }


            // 🔹 Récupérer les prix par paliers filtrés par pays
            $quantitiesForCountry = function ($countryCode) use ($wp) {
                $result = [];
                foreach ($wp->getBulkQuantities() as $quantity) {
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

            $countryCode = strtoupper($countryCode); // Ensure uppercase (FR, MA)

            $frItem = [
                'productTitle' => $frTranslate ?? $product->getFullTitle(),
                'quantities' => $quantitiesForCountry($countryCode),
            ];

            $enItem = [
                'productTitle' => $enTranslate ?? $product->getFullTitle(),
                'quantities' => $quantitiesForCountry($countryCode),
            ];

            // dd($frItem);


            $dataFr[] = $frItem;
            $dataEn[] = $enItem;
        }


        $pdfContent = $this->bulkInvoiceGenerator->generateBulkProductInvoice($dataFr, $dataEn, $countryCode, $bulk);

         $fileName = '/invoice_' . $bulk->getReference() . '.pdf';
        $this->publicUploaderService->uploadTo('wholesaleInvoiceDir', $fileName, $pdfContent);


        return new Response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $bulk->getReference() . '.pdf"'
        ]);
    }
}
