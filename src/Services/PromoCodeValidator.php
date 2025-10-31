<?php

// src/Service/PromoCodeValidator.php
namespace App\Services;

use App\Entity\User;
use App\Entity\PromoCode;
use App\Repository\UserPromoCodeRepository;

class PromoCodeValidator
{
    public function __construct(
        private UserPromoCodeRepository $userPromoCodeRepo
    ) {}

    public function validate(User $user, PromoCode $promoCode): void
    {
        // Rule 1: Check promo code validity (dates/status)
        if (!$promoCode->isValid()) {
            throw new \InvalidArgumentException("Promo code is expired or inactive.");
        }

        // Rule 2: Check country match
        if ($user->getCountry() !== $promoCode->getCountry()) {
            throw new \InvalidArgumentException("Promo code not valid in your country.");
        }

        // Rule 3: Check if user already used this promo code
        if ($this->userPromoCodeRepo->existsForUserAndPromoCode($user, $promoCode)) {
            throw new \InvalidArgumentException("You have already used this promo code.");
        }
    }
}
