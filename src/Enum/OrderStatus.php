<?php

namespace App\Enum;

enum OrderStatus: string
{
    case PENDING = 'PENDING';
    case CONFIRMED = 'CONFIRMED';
    case PICKUP = 'PICKUP';
    case COMPLETED = 'COMPLETED';
    case IN_SHIPPING = 'IN_SHIPPING';
    case CANCELED = 'CANCELED';
}