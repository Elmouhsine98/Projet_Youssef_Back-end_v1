<?php

namespace App\Controller;

use App\Entity\Quotation;
use App\Services\InvoiceGeneratorService;
use App\Services\InvoiceService;
use App\Services\OrderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Mailer\MailerInterface;
use Twig\Environment;

class QuotationController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private OrderService $orderService,
        private InvoiceService $invoiceService,
        private InvoiceGeneratorService $invoiceGeneratorService,
        private MailerInterface $mailer,
        private Environment $twig,
        private Security $security
    ) {}

    #[Route('/api/quotation/{id}/invoice/{type}', name: 'quotation_invoice')]
    public function generateInvoice(Quotation $quotation, $type): Response
    {
        // if (!$this->security->isGranted('ACCESS_ROUTE', 'PRINT_INVOICE')) {
        //     throw $this->createAccessDeniedException('Access Denied.');
        // }

        $quotationItems = $quotation->getQuotationItems()->toArray();
        $languageCode = $quotation->getLanguage()?->getCode() ?? 'fr';
        $pdfType = $type === "f" ? "Facture" : "Devis Proformat";

        $items = array_map(function ($item) use ($languageCode) {
            $product = $item->getProduct();
            $translate = array_filter(
                $product->getProductTranslates()->toArray(),
                fn($t) => $t->getLanguage()->getCode() === $languageCode
            );
            $translate = reset($translate);

            return [
                'productTitle' => $translate ? $translate->getFullTitle() : $product->getLabel(),
                'quantity' => $item->getQuantity(),
                'price' => $item->getPrice(),
                'total' => $item->getPrice() * $item->getQuantity(),
            ];
        }, $quotationItems);

        $data = [
            'reference' => $quotation->getReference(),
            'createdAt' => $quotation->getCreatedAt(),
            'status' => $quotation->getStatus()->value,
            'currency' => $quotation->getCurrency(),
            'tva' => $quotation->getTva(),
            'tvaPrice' => $quotation->getTotalTTC() - $quotation->getTotalHT() - $quotation->getShipping(),
            'totalHT' => $quotation->getTotalHT(),
            'shipping' => $quotation->getShipping(),
            'totalTTC' => $quotation->getTotalTTC(),
            'wholesale' => $quotation->getWholesale(),
            'items' => $items,
            'languageCode' => $languageCode,
            'pdfType' => $pdfType,
        ];

        $pdfContent = $this->invoiceGeneratorService->generateOrderInvoice($data);
        $this->invoiceService->saveInvoiceToPublicFolder($data['reference'], $pdfContent);


        return new Response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $quotation->getReference() . '.pdf"'
        ]);
    }
}
