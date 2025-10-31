<?php

namespace App\Enum;

enum RoleEnum: string
{
    case ROLE_SUPER_ADMIN = 'ROLE_SUPER_ADMIN';
    case ROLE_ADMIN = 'ROLE_ADMIN';
    case ROLE_USER = 'ROLE_ENTITYNAME';
    case ROLE_DRIVER = 'ROLE_DRIVER';
    case ROLE_PASSENGER = 'ROLE_PASSENGER';
}


