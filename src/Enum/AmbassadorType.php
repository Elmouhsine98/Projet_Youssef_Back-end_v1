<?php

namespace App\Enum;

enum AmbassadorType: string
{
    case CELEBRITE = 'Célébrité';
    case BEST_SELLER = 'Best seller';
    case COLLABORATEUR = 'Collaborateur';
    case INFLUENCEUSE = 'Influenceuse';
    case TESTEUSE = 'Testeuse';
    case REPRESENTANT = 'Représentant';
    case CLIENT = 'Client';
    case EMPLOYE = 'Employé';
    case OTHER = 'OTHER';
}
