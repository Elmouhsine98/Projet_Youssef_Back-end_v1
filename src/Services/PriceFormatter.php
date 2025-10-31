<?php

namespace App\Services;

class PriceFormatter
{
    public function __construct() {}

    public function formatPrice($priceString)
    {
        $numericPrice = (float) $priceString;

        return number_format($numericPrice, 2, '.', ' ');
    }
}
