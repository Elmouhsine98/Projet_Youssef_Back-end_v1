<?php

namespace App\Services;

use TCPDF;
use Twig\Environment;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class WholesaleProductInvoiceGeneratorService
{
    private $twig;
    private $params;

    public function __construct(Environment $twig, ParameterBagInterface $params)
    {
        $this->twig = $twig;
        $this->params = $params;
    }

    public function generateWholesaleProductInvoice(array $dataFr, array $dataEn, string $countryCode, $wholesale): string
    {
        $headerHtml = $this->twig->render('wholesale/header.html.twig', [
            'logoPath' => $this->params->get('kernel.project_dir') . '/public/images/logo.png',
            'countryCode' => $countryCode,
            'wholesale' => $wholesale,
        ]);

        $footerTemplate = $countryCode === 'FR'
            ? 'wholesale/fr_footer.html.twig'
            : 'wholesale/ma_footer.html.twig';

        $footerHtml = $this->twig->render($footerTemplate, [
            'pageNum' => '{PAGE_NUM}',
            'totalPages' => '{PAGE_TOTAL}'
        ]);


        // 📄 PDF instance
        $pdf = new class($headerHtml, $footerHtml) extends \TCPDF {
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
                $this->SetMargins(10, 45, 10);
                $this->SetHeaderMargin(5);
            }

            public function Header()
            {
                $this->writeHTMLCell(0, 0, '', '', $this->headerHtml, 0, 1, 0, true, '', true);
            }

            public function Footer()
            {
                $this->SetY(-25);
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

        // dd($dataFr);

        $chunkedDataFr = array_chunk($dataFr, 45);
        $chunkedDataEn = array_chunk($dataEn, 45);

        // ✅ Rendu du corps avec les deux langues
        $bodyHtml = $this->twig->render('wholesale/wholesale_invoice.html.twig', [
            'productsFr' => $chunkedDataFr,
            'productsEn' => $chunkedDataEn,
            'countryCode' => $countryCode,
            'wholesale' => $wholesale,
        ]);

        $pdf->writeHTML($bodyHtml, true, false, true, false, '');

        return $pdf->Output('wholesale_invoice.pdf', 'S');
    }
}
