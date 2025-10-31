<?php

namespace App\EventListener\OfflineOrder;

use App\Entity\OfflineOrder;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Events;

#[AsEntityListener(event: Events::prePersist, method: 'prePersist', entity: OfflineOrder::class)]
class PrePersistOfflineOrder
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function prePersist(OfflineOrder $entity, PrePersistEventArgs $args): void {}
}
