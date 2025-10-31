<?php

namespace App\Enum;

enum PaymentMethod: string
{
    case CMI = 'CMI';
    case COD = 'COD';
    case STRIPE = 'STRIPE';
}
