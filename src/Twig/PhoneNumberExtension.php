<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class PhoneNumberExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('format_phone', [$this, 'formatPhoneNumber']),
        ];
    }

    public function formatPhoneNumber(?string $number): string
    {
        if (!$number) return '';

        // Remove all non-digit characters except +
        $cleaned = preg_replace('/[^+0-9]/', '', $number);

        // Example: +33695839120 => +33 (0) 6 95 83 91 20
        if (preg_match('/^\+?(\d{2})(\d{1})(\d{2})(\d{2})(\d{2})(\d{2})$/', $cleaned, $matches)) {
            return sprintf(
                '+%s (0) %s %s %s %s %s',
                $matches[1],
                $matches[2],
                $matches[3],
                $matches[4],
                $matches[5],
                $matches[6]
            );
        }

        // Default fallback formatting (group by 2)
        return trim(chunk_split($cleaned, 2, ' '));
    }
}
