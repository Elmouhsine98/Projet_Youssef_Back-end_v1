<?php

// src/Controller/PromoCodeController.php
namespace App\Controller;

use App\Entity\PromoCode;
use App\Entity\UserPromoCode;
use App\Services\PrePromoCodeValidator;
use App\Services\PromoCodeValidator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;

class PromoCodeController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PrePromoCodeValidator $validator,
        // private PromoCodeValidator $validator,
        private SerializerInterface $serializer
    ) {}

    // #[Route('/api/promo-codes/use', name: 'use_promo_code', methods: ['POST'])]
    public function yusePromoCode(Request $request): JsonResponse
    {
        $user = $this->getUser();
        $data = json_decode($request->getContent(), true);

        // Find the promo code by name
        $promoCode = $this->entityManager->getRepository(PromoCode::class)
            ->findOneBy(['name' => $data['code']]);

        if (!$promoCode) {
            return $this->json(['error' => 'Invalid promo code.'], 400);
        }

        try {
            // Validate the promo code
            $this->validator->validate($user, $promoCode);

            // Record the usage
            $userPromoCode = new UserPromoCode();
            $userPromoCode->setUser($user);
            $userPromoCode->setPromoCode($promoCode);

            $this->entityManager->persist($userPromoCode);
            $this->entityManager->flush();


            // Serialize the promo code to return it in the response
            $promoCodeData = $this->serializer->serialize($promoCode, 'json', [
                'groups' => ['promoCode:all'] // Use the serialization group for PromoCode
            ]);

            return $this->json([
                'success' => 'Promo code applied successfully.',
                'promoCode' => json_decode($promoCodeData, true) // Return the promo code as an array
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    public function usePromoCode(Request $request): JsonResponse
    {
        $user = $this->getUser();
        $data = json_decode($request->getContent(), true);

        $promoCode = $this->entityManager->getRepository(PromoCode::class)
            ->findOneBy(['name' => $data['code']]);

        if (!$promoCode) {
            return $this->json(['error' => 'Invalid promo code.'], 400);
        }

        try {
            // Validate promo code (status, dates, country)
            $this->validator->validate($user, $promoCode);

            // Return the promo code details
            $promoCodeData = $this->serializer->serialize($promoCode, 'json', [
                'groups' => ['promoCode:all']
            ]);

            return $this->json([
                'success' => 'Promo code is valid.',
                'promoCode' => json_decode($promoCodeData, true)
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    #[Route('/api/promo_code/unuse', name: 'remove_order_promo_code', methods: ['DELETE'])]
    public function removePromoCode(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $user = $this->getUser();

        $promoCode = $this->entityManager->getRepository(PromoCode::class)
            ->findOneBy(['name' => $data['code']]);;

        if (!$promoCode) {
            return $this->json(['error' => 'No promo code'], 400);
        }

        $userPromoCode = $this->entityManager->getRepository(UserPromoCode::class)
            ->findOneBy(['user' => $user, 'promoCode' => $promoCode]);
        if ($userPromoCode) {
            $this->entityManager->remove($userPromoCode);
        }

        $this->entityManager->flush();

        return $this->json(['success' => 'Promo code removed successfully.']);
    }
}
