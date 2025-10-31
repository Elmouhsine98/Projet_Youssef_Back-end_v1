<?php

namespace App\Enum;

enum PaymentStatus: string
{
    case PENDING = 'PENDING';
    case COMPLETED = 'COMPLETED';
    case FAILED = 'FAILED';
    case PAID = 'PAID';
    case UNPAID = 'UNPAID';
    case _3D_SECURE_REQUIRED = '_3D_SECURE_REQUIRED';
}
