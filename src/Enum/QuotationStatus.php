<?php

namespace App\Enum;

enum QuotationStatus: string
{
    case PENDING = 'PENDING';
    case SENT = 'SENT';
    case ACCEPTED = 'ACCEPTED';
    case REJECTED = 'REJECTED';
    case CANCELLED = 'CANCELLED';
}
