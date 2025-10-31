<?php

namespace App\Enum;

enum PartnerType: string
{
    case WHOLESALE = "marchand de gros";
    case BULK = "marchand de vrac matiere blanche";
    case AMBASSADOR = "devenir ambassadeur d'argori";
}
