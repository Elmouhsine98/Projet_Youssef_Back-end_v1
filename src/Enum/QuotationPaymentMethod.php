<?php

namespace App\Enum;

enum QuotationPaymentMethod: string
{
    case CMI = 'CMI';
    case COD = 'COD';
    case STRIPE = 'STRIPE';
    case BANK_TRANSFER = 'BANK_TRANSFER';
}
