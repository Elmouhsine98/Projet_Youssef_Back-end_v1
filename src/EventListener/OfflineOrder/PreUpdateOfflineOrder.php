<?php

namespace App\EventListener\OfflineOrder;

use App\Entity\OfflineOrder;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;

#[AsEntityListener(event: Events::preUpdate, method: 'preUpdate', entity: OfflineOrder::class)]
class PreUpdateOfflineOrder
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger
    ) {}

    public function preUpdate(OfflineOrder $offlineOfflineOrder, PreUpdateEventArgs $args): void
    {
    }

    
}
