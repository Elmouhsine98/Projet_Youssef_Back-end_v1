<?php

namespace App\Services;

use App\Entity\Order;
use App\Enum\PaymentStatus;
use Doctrine\ORM\EntityManagerInterface;

class OrderService
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {}

    public function updatePaymentStatus(string $reference, PaymentStatus $newPaymentStatus): bool
    {
        $this->entityManager->beginTransaction();

        try {
            $qb = $this->entityManager->createQueryBuilder();
            $qb->update(Order::class, 'o')
                ->set('o.paymentStatus', ':newPaymentStatus')
                ->where('o.reference = :reference')
                ->setParameter('newPaymentStatus', $newPaymentStatus)
                ->setParameter('reference', $reference);

            $affectedRows = $qb->getQuery()->execute();
            $this->entityManager->commit();

            return $affectedRows > 0;
        } catch (\Exception $e) {
            $this->entityManager->rollback();
            return false;
        }
    }
}
