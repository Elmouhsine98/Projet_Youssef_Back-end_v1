<?php

namespace App\Services;

use TCPDF;
use Twig\Environment;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class InvoiceGeneratorService
{
    private $twig;
    private $params;

    public function __construct(Environment $twig, ParameterBagInterface $params)
    {
        $this->twig = $twig;
        $this->params = $params;
    }

    public function generateOrderInvoice(array $orderData): string
    {
        // Split items into chunks of 10 per page
        $chunkedItems = array_chunk($orderData['items'], 19);

        // Render header template
        $headerHtml = $this->twig->render('invoice/header.html.twig', [
            'logoPath' => $this->params->get('kernel.project_dir') . '/public/images/logo.png',
            'order' => $orderData,
            'chunkedItems' => $chunkedItems
        ]);

        $maFooterData = $this->twig->render('invoice/ma_footer.html.twig', [
            'contactEmail' => 'argori.info@gmail.com',
            'contactEmail2' => 'contact@argori.com',
            'phone1' => '+33 (0) 768 968 507',
            'phone2' => '+33 (0) 695 839 120',
            'address' => '29 B, rue Salvador Allende, 92220 Bagneux, France',
            'pageNum' => '{PAGE_NUM}',
            'totalPages' => '{PAGE_TOTAL}'
        ]);

        $frFooterData = $this->twig->render('invoice/fr_footer.html.twig', [
            'contactEmail' => 'argori.info@gmail.com',
            'contactEmail2' => 'contact@argori.com',
            'phone1' => '+33 (0) 768 968 507',
            'phone2' => '+33 (0) 695 839 120',
            'address' => '29 B, rue Salvador Allende, 92220 Bagneux, France',
            'pageNum' => '{PAGE_NUM}',
            'totalPages' => '{PAGE_TOTAL}'
        ]);

        // Render footer template with page number placeholders
        $footerHtml = $orderData['currency'] === 'EUR' ? $frFooterData : $maFooterData;

        // Create custom PDF instance
        $pdf = new class($headerHtml, $footerHtml) extends TCPDF {
            private $headerHtml;
            private $footerHtml;

            public function __construct(string $headerHtml, string $footerHtml)
            {
                parent::__construct(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
                $this->headerHtml = $headerHtml;
                $this->footerHtml = $footerHtml;
                $this->SetCreator(PDF_CREATOR);
                $this->SetAuthor('ARGORI');
                $this->SetFooterMargin(25);
                $this->SetAutoPageBreak(true, 25);
                $this->SetMargins(15, 68, 15); // Adjusted top margin
                $this->SetHeaderMargin(15);
            }

            public function Header()
            {
                $this->writeHTMLCell(0, 0, '', '', $this->headerHtml, 0, 1, 0, true, '', true);
            }

            public function Footer()
            {
                $this->SetY(-25);
                // Replace placeholders with actual page numbers
                $footerHtml = str_replace(
                    ['{PAGE_NUM}', '{PAGE_TOTAL}'],
                    [$this->getAliasNumPage(), $this->getAliasNbPages()],
                    $this->footerHtml
                );
                $this->writeHTMLCell(0, 0, '', '', $footerHtml, 0, 1, 0, true, '', true);
            }
        };

        $pdf->AddPage();
        $pdf->SetFont('dejavusans', '', 10);
        $pdf->setCellHeightRatio(1.25);
        $pdf->setFontSubsetting(true);
        $pdf->setRTL(false);
        $pdf->setPrintHeader(true);
        $pdf->setPrintFooter(true);

        $currencySymbol = match ($orderData['currency'] ?? 'EUR') {
            'MAD' => 'MAD',
            'EUR' => '€',
            default => '€',
        };

        $shipping = '';

        if (($orderData['shipping'] ?? 0) == 0) {
            $shipping = match ($orderData['languageCode']) {
                'fr' => 'Gratuit',
                'en' => 'Free',
                default => 'Free',
            };
        } else {
            $shipping = number_format($orderData['shipping'], 2, ',', ' ') . ' ' . $currencySymbol;
        }

        // Render body content
        $bodyHtml = $this->twig->render('invoice/quotation_invoice.html.twig', [
            'order' => $orderData,
            'chunkedItems' => $chunkedItems,
            'currencySymbol' => $currencySymbol,
            'shipping' => $shipping
        ]);

        $pdf->writeHTML($bodyHtml, true, false, true, false, '');

        return $pdf->Output($orderData['reference'] . '.pdf', 'S');
    }
}
