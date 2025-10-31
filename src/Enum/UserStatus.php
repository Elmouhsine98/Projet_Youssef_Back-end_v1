<?php

namespace App\Enum;

enum UserStatus: string
{
    case APPROVED = "APPROVED";
    case BLOCKED = "BLOCKED";
    case SUSPENDED = "SUSPENDED";
}
