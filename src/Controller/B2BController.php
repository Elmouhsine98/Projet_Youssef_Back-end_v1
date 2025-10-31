<?php

namespace App\Controller;

use App\Entity\Bulk;
use App\Entity\BulkProduct;
use App\Entity\Wholesale;
use App\Entity\WholesaleProduct;
use App\Repository\WholesaleProductRepository;
use App\Services\BulkInvoiceDataBuilder;
use App\Services\PublicUploaderService;
use App\Services\BulkProductInvoiceGeneratorService;
use App\Services\GeolocationService;
use App\Services\WholesaleInvoiceDataBuilder;
use App\Services\WholesaleProductInvoiceGeneratorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class B2BController extends AbstractController
{
    private ?array $countryInfo = null;
    public function __construct(
        private EntityManagerInterface $entityManager,
        private WholesaleProductRepository $wholesaleProductRepository,
        private WholesaleProductInvoiceGeneratorService $wholesaleInvoiceGenerator,
        private PublicUploaderService $publicUploaderService,
        private BulkProductInvoiceGeneratorService $bulkInvoiceGenerator,
        private GeolocationService $geolocationService,
        private WholesaleInvoiceDataBuilder $wholesaleInvoiceDataBuilder,
        private BulkInvoiceDataBuilder $bulkInvoiceDataBuilder

    ) {}

    #[Route('/api/wholesale/{id}/invoice', name: 'wholesale_invoice', methods: ['GET'])]
    public function generateWholesaleInvoice(int $id, Request $request): Response
    {
        $this->countryInfo ??= $this->geolocationService->lookup($request);

        $countryCode = $this->countryInfo['code'] ?? "FR";
        $response = $this->wholesaleInvoiceDataBuilder->build($request, $id, $countryCode);

        // Si erreur (wholesale introuvable)
        if ($response instanceof JsonResponse) {
            return $response;
        }

        // Sinon on extrait les données construites
        extract($response); // $wholesale, $dataFr, $dataEn, $countryCode

        $pdfContent = $this->wholesaleInvoiceGenerator->generateWholesaleProductInvoice(
            $dataFr,
            $dataEn,
            $countryCode,
            $wholesale
        );

        $fileName = '/invoice_' . $wholesale->getReference() . '.pdf';
        $this->publicUploaderService->uploadTo('wholesaleInvoiceDir', $fileName, $pdfContent);

        return new Response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $wholesale->getReference() . '.pdf"'
        ]);
    }

    #[Route('/api/bulk/{id}/invoice', name: 'bulk_invoice', methods: ['GET'])]
    public function generateBulkInvoice(int $id, Request $request): Response
    {
        $this->countryInfo ??= $this->geolocationService->lookup($request);
        $countryCode = $this->countryInfo['code'] ?? "FR";

        $response = $this->bulkInvoiceDataBuilder->build($request, $id, $countryCode);

        if (!is_array($response)) {
            return $response; // renvoie JsonResponse si erreur
        }

        extract($response); // donne $bulk, $dataFr, $dataEn, $countryCode

        $pdfContent = $this->bulkInvoiceGenerator->generateBulkProductInvoice($dataFr, $dataEn, $countryCode, $bulk);

        $fileName = '/invoice_' . $bulk->getReference() . '.pdf';
        $this->publicUploaderService->uploadTo('bulkInvoiceDir', $fileName, $pdfContent);

        return new Response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $bulk->getReference() . '.pdf"'
        ]);
    }
}
