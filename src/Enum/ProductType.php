<?php

namespace App\Enum;

enum ProductType: string
{
    case PARENT = "PARENT";
    case VARIANT = "VARIANT";
    case FINAL = "FINAL";
}
