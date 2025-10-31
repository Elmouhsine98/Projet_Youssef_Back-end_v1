<?php

namespace App\Services;

use TCPDF;
use Twig\Environment;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class PdfGeneratorService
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
        $chunkedItems = array_chunk($orderData['items'], 10);

        // Render header and footer templates
        $headerHtml = $this->twig->render('pdf/header.html.twig', [
            'logoPath' => $this->params->get('kernel.project_dir') . '/public/images/logo.png'
        ]);

        // Render footer with dynamic data
        $footerHtml = $this->twig->render('pdf/footer.html.twig', [
            'contactEmail' => 'argori.info@gmail.com',
            'contactEmail2' => 'contact@argori.com',
            'phone1' => '+33 (0) 768 968 507',
            'phone2' => '+33 (0) 695 839 120',
            'address' => '29 B, rue Salvador Allende, 92220 Bagneux, France',
            'pageNum' => '{PAGE_NUM}',
            'totalPages' => '{PAGE_TOTAL}'
        ]);

        // Create custom PDF instance with header and footer HTML
        $pdf = new class($headerHtml, $footerHtml) extends TCPDF {
            private $headerHtml;
            private $footerHtml;

            public function __construct(string $headerHtml, string $footerHtml)
            {
                parent::__construct(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

                $this->headerHtml = $headerHtml;
                $this->footerHtml = $footerHtml;

                // PDF configuration
                $this->SetCreator(PDF_CREATOR);
                $this->SetAuthor('Your Company Name');
                $this->SetMargins(15, 25, 15); // left, top, right
                $this->SetHeaderMargin(10);
                $this->SetFooterMargin(25); // increased footer margin
                $this->SetAutoPageBreak(true, 25);
            }

            // Custom header using pre-rendered HTML
            public function Header()
            {
                $this->writeHTMLCell(
                    0,
                    0,
                    '',
                    '',
                    $this->headerHtml,
                    0,
                    1,
                    0,
                    true,
                    '',
                    true
                );
            }

            // Custom footer using pre-rendered HTML
            public function Footer()
            {
                // Position at 15 mm from bottom
                $this->SetY(-15);
                $this->writeHTMLCell(
                    0,
                    0,
                    '',
                    '',
                    $this->footerHtml,
                    0,
                    1,
                    0,
                    true,
                    '',
                    true
                );
            }
        };

        $pdf->AddPage();
        $pdf->SetFont('dejavusans', '', 10);

        // Generate HTML from body template
        $bodyHtml = $this->twig->render('emails/order_invoice.html.twig', [
            'order' => $orderData,
            'user' => $orderData['user'],
            'chunkedItems' => $chunkedItems,
        ]);

        // Write HTML content
        $pdf->writeHTML($bodyHtml, true, false, true, false, '');

        // Return PDF content
        return $pdf->Output('invoice_' . $orderData['reference'] . '.pdf', 'S');
    }
}
