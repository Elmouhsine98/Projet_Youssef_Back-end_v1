<?php

namespace App\Enum;

enum OlivraisonStatus: string
{
    case CREATED     = 'CREATED';
    case CONFIRMED   = 'CONFIRMED';
    case PICKUP      = 'PICKUP';
    case PICKEDUP    = 'PICKEDUP';
    case INHOUSE     = 'INHOUSE';
    case TRANSIT     = 'TRANSIT';
    case REPORTED    = 'REPORTED';
    case SCHEDULED   = 'SCHEDULED';
    case RECIVED     = 'RECIVED'; // (à corriger ? "RECEIVED" ?)
    case DELIVERED   = 'DELIVERED';
    case CANCELED    = 'CANCELED';
    case RETURNED    = 'RETURNED';
    case INTERESTED  = 'INTERESTED';
    case ARCHIVED    = 'ARCHIVED';
    case DELETED     = 'DELETED';
    case ENROUTE     = 'ENROUTE';
}
