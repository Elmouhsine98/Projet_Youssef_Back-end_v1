<?php

namespace App\EventListener\Order;

use App\Entity\Olivraison;
use App\Entity\Order;
use App\Enum\OlivraisonStatus;
use App\Services\EntityChangeSetStorage;
use App\Services\OlivraisonService;
use DateTimeImmutable;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Events;

#[AsEntityListener(event: Events::preUpdate, method: 'preUpdate', entity: Order::class)]
#[AsEntityListener(event: Events::postUpdate, method: 'postUpdate', entity: Order::class)]
class PostUpdateOrder
{
    private EntityChangeSetStorage $changeSetStorage;

    public function __construct(
        EntityChangeSetStorage $changeSetStorage,
        private EntityManagerInterface $entityManager,
        private OlivraisonService $olivraisonService
    ) {
        $this->changeSetStorage = $changeSetStorage;
    }

    public function preUpdate(Order $order, PreUpdateEventArgs $args): void
    {
        $changeSet = $args->getEntityChangeSet();
        $this->changeSetStorage->setChangeSet(Order::class, $order->getId(), $changeSet);
    }

    public function postUpdate(Order $order, PostUpdateEventArgs $args): void
    {
        $changeSet = $this->changeSetStorage->getChangeSet(Order::class, $order->getId());

        if (!isset($changeSet['orderStatus'])) {
            return;
        }

        $newStatus = $changeSet['orderStatus'][1]; // [old, new]

        if ($newStatus !== 'CONFIRMED') {
            return;
        }

        // Vérifie qu’il y a une adresse de livraison valide
        $address = $order->getDeliveryAddress();
        if (!$address) {
            return;
        }

        // Construction du payload pour Olivraison
        $payload = [
            "price" => $order->getPrice(),
            "orderId" => $order->getReference(),
            "comment" => $order->getComment(),
            "description" => "Commande N°: " . $order->getReference(),
            "inventory" => true,
            "name" => "Commande N°: " . $order->getReference(),
            "destination" => [
                "name" => $address->getFullName(),
                "phone" => $address->getTelephone(),
                "city" => $address->getVille(),
                "streetAddress" => $address->getAddress(),
            ]
        ];

        // dd($payload);

        try {
            // Appel au service pour créer le colis
            // /** @var \App\Services\OlivraisonService $olivraisonService */
            // $olivraisonService = $this->entityManager->getRepository(Olivraison::class)
            //     ->getClassMetadata()->reflClass
            //     ->newInstanceWithoutConstructor(); // récupération via service recommandé si en DI

            // $olivraisonService = $this->entityManager->getc()->get(\App\Services\OlivraisonService::class);
            $response = $this->olivraisonService->request('POST', 'package', ['json' => $payload]);

            if (!isset($response['trackingID'])) {
                return;
            }

            // Création de l'entité Olivraison
            $olivraison = new Olivraison();
            $olivraison
                ->setCommand($order)
                ->setTrackingId($response['trackingID'])
                ->setStatus(OlivraisonStatus::CONFIRMED)
                ->setUpdatedAt(new DateTimeImmutable());

            $this->entityManager->persist($olivraison);
            $this->entityManager->flush();
        } catch (\Throwable $e) {
            // Log ou notifier si nécessaire
        }
    }
}
