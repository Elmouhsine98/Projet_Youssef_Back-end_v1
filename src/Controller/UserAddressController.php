<?php

namespace App\Controller;

use App\Entity\UserAddress;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class UserAddressController extends AbstractController
{
    public function __construct(protected EntityManagerInterface $entityManager)
    {
        $entityManager = $this->entityManager;
    }


    #[IsGranted('ROLE_ENTITYNAME', message: 'You are not authorized to access this resource.')]
    #[Route('api/user_Address/user_id/{user_id}', name: 'find_user_address', methods: ['GET'])]
    public function findUserAddress($user_id)
    {
        $deliveryAddress   = $this->entityManager->getRepository(UserAddress::class)->findUserdeliveryAddress($user_id);
        $billingAddress = $this->entityManager->getRepository(UserAddress::class)->findUserbillingAddress($user_id);

        return $this->json([
            'deliveryAddress' => $deliveryAddress,
            'billingAddress' => $billingAddress,
        ]);
    }

    #[IsGranted('ROLE_ENTITYNAME', message: 'You are not authorized to access this resource.')]
    #[Route('api/user_billing_address/user_id={user_id}&address_id={address_id}', name: 'find_user_billing_address', methods: ['GET'])]
    public function findUserbillingAddressById($user_id, $address_id)
    {
        $billingAddress = $this->entityManager->getRepository(UserAddress::class)->findUserAddressById($user_id, $address_id);

        return $this->json([
            'billingAddress' => $billingAddress,
        ]);
    }

    #[IsGranted('ROLE_ENTITYNAME', message: 'You are not authorized to access this resource.')]
    #[Route('api/user_delivery_address/user_id={user_id}&address_id={address_id}', name: 'find_user_delivery_address', methods: ['GET'])]
    public function findUserdeliveryAddressById($user_id, $address_id)
    {
        $deliveryAddress = $this->entityManager->getRepository(UserAddress::class)->findUserAddressById($user_id, $address_id);

        return $this->json([
            'deliveryAddress' => $deliveryAddress,
        ]);
    }

    #[IsGranted('ROLE_ENTITYNAME', message: 'You are not authorized to access this resource.')]
    #[Route('api/check-address/userId={userId}&addressType={addressType}', name: 'check_address', methods: ['GET'])]
    public function checkUserAddress($userId, $addressType)
    {
        $result = $this->entityManager->getRepository(UserAddress::class)->checkUserAddress($userId, $addressType);

        return $this->json([
            'count' => $result,
        ]);
    }
}
