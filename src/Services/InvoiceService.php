<?php

namespace App\Services;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class InvoiceService
{
    public function __construct(private ParameterBagInterface $param)
    {
        // $this->invoiceDir = $projectDir . '/public/pdf/invoice';
    }

    public function saveInvoiceToPublicFolder(string $reference, string $pdfContent): string
    {
        // if (!is_dir($this->invoiceDir)) {
        //     mkdir($this->invoiceDir, 0775, true);
        // }

        $filePath = $this->param->get('invoiceDir') . '/invoice_' . $reference . '.pdf';
        file_put_contents($filePath, $pdfContent);

        return $filePath;
    }
}
