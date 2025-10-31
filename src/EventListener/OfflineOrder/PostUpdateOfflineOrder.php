<?php

namespace App\EventListener\OfflineOrder;

use App\Entity\OfflineOlivraison;
use App\Entity\OfflineOrder;
use App\Enum\OlivraisonStatus;
use App\Services\EntityChangeSetStorage;
use App\Services\OlivraisonService;
use DateTimeImmutable;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Events;

#[AsEntityListener(event: Events::preUpdate, method: 'preUpdate', entity: OfflineOrder::class)]
#[AsEntityListener(event: Events::postUpdate, method: 'postUpdate', entity: OfflineOrder::class)]
class PostUpdateOfflineOrder
{
    private EntityChangeSetStorage $changeSetStorage;

    public function __construct(
        EntityChangeSetStorage $changeSetStorage,
        private EntityManagerInterface $entityManager,
        private OlivraisonService $olivraisonService
    ) {
        $this->changeSetStorage = $changeSetStorage;
    }

    public function preUpdate(OfflineOrder $offlineOrder, PreUpdateEventArgs $args): void
    {
        $changeSet = $args->getEntityChangeSet();
        $this->changeSetStorage->setChangeSet(OfflineOrder::class, $offlineOrder->getId(), $changeSet);
    }

    public function postUpdate(OfflineOrder $offlineOrder, PostUpdateEventArgs $args): void
    {
        $changeSet = $this->changeSetStorage->getChangeSet(OfflineOrder::class, $offlineOrder->getId());

        if (!isset($changeSet['orderStatus'])) {
            return;
        }

        $newStatus = $changeSet['orderStatus'][1];

        if ($newStatus !== 'CONFIRMED') {
            return;
        }

        // Construction du payload
        $payload = [
            "price" => $offlineOrder->getPrice(),
            "orderId" => $offlineOrder->getReference(),
            "comment" => $offlineOrder->getComment(),
            "description" => "Commande N°: " . $offlineOrder->getReference(),
            "inventory" => true,
            "name" => "Commande N°: " . $offlineOrder->getReference(),
            "destination" => [
                "name" => $offlineOrder->getFullName(),
                "phone" => $offlineOrder->getTelephone(),
                "city" => $offlineOrder->getVille(),
                "streetAddress" => $offlineOrder->getAddress(),
            ]
        ];

        try {
            // Envoi à Olivraison
            $response = $this->olivraisonService->request('POST', 'package', [
                'json' => $payload,
            ]);

            if (!isset($response['trackingID'])) {
                return;
            }

            // Création de l'entité OfflineOlivraison
            $olivraison = new OfflineOlivraison();
            $olivraison
                ->setOfflineOrder($offlineOrder)
                ->setTrackingId($response['trackingID'])
                ->setStatus(OlivraisonStatus::CONFIRMED)
                ->setUpdatedAt(new DateTimeImmutable());

            $this->entityManager->persist($olivraison);
            $this->entityManager->flush();
        } catch (\Throwable $e) {
            // TODO : ajouter log ou monitoring si besoin
        }
    }
}
