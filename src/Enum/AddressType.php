<?php

namespace App\Enum;

enum AddressType: string
{
    case DELIVERY = 'DELIVERY';
    case BILLING = 'BILLING';
}
