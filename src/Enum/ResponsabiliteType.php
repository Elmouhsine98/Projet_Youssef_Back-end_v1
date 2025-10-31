<?php

namespace App\Enum;

enum ResponsabiliteType: string
{
    case DIRECTEUR = 'Directeur/Directrice';
    case GERANT = 'Gérant/Gérante';
    case AGENT_COMMERCIAL = 'Agent commercial';
    case AUTRES = 'AUTRES';
}
