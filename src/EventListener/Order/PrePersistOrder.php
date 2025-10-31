<?php

namespace App\EventListener\Order;

use App\Entity\Order;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Events;

#[AsEntityListener(event: Events::prePersist, method: 'prePersist', entity: Order::class)]
class PrePersistOrder
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function prePersist(Order $entity, PrePersistEventArgs $args): void {}
}
