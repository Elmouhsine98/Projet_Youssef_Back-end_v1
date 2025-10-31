<?php

namespace App\Controller;

use App\Entity\OfflineOrder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class OfflineOrderController extends AbstractController
{
    public function __construct(protected EntityManagerInterface $entityManager)
    {
        $entityManager = $this->entityManager;
    }

    #[Route('api/last-offlineorder', name: 'last_offline_order', methods: ['GET'])]
    public function getLastOfflineOrder(): Response
    {
        $lastOrder = $this->entityManager->getRepository(OfflineOrder::class)->findOneBy([], ['id' => 'DESC']);

        if ($lastOrder) {
            return $this->json([
                'lastOrderId' => $lastOrder->getId(),
            ]);
        } else {
            return $this->json([
                'lastOrderId' => 0,
            ]);
        }
    }

}
