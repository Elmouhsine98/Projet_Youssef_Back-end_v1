<?php

namespace App\Services;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class PublicUploaderService
{
    public function __construct(private ParameterBagInterface $params) {}

    /**
     * Upload file content to a configured full folder path from parameters.
     *
     * @param string $targetDirKey  Parameter key (e.g. 'invoiceDir', 'avatarDir')
     * @param string $filename      Filename to save (e.g. 'invoice_123.pdf')
     * @param string $content       File content
     * @return string Full file path where it was saved
     */
    public function uploadTo(string $targetDirKey, string $filename, string $content): string
    {
        $dir = $this->params->get($targetDirKey);

        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filePath = rtrim($dir, '/') . '/' . $filename;
        file_put_contents($filePath, $content);

        return $filePath;
    }

    /**
     * Get relative public URL based on configured path (optional).
     *
     * @param string $targetDirKey Parameter key (e.g. 'invoiceDir')
     * @param string $filename     File name
     * @param string $publicRoot   Path to public (optional, default = /public)
     * @return string Relative URL
     */
    public function getPublicUrl(string $targetDirKey, string $filename, string $publicRoot = '/public'): string
    {
        $fullPath = $this->params->get($targetDirKey);
        $relative = str_replace(realpath($this->params->get('kernel.project_dir') . $publicRoot), '', realpath($fullPath));
        return rtrim($relative, '/') . '/' . $filename;
    }
}
