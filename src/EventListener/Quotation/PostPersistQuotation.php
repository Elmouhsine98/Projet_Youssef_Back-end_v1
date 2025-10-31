<?php

namespace App\EventListener\Quotation;

use App\Entity\PartnerRequest;
use App\Entity\Quotation;
use App\Entity\User;
use App\Entity\UserPromoCode;
use App\Services\PromoCodeValidator;
use App\Utils\ReferenceGenerator;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\Events;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

#[AsEntityListener(event: Events::preUpdate, method: 'preUpdate', entity: Quotation::class)]
#[AsEntityListener(event: Events::postUpdate, method: 'postUpdate', entity: Quotation::class)]
#[AsEntityListener(event: Events::postPersist, method: 'postPersist', entity: Quotation::class)]
#[AsEntityListener(event: Events::prePersist, method: 'prePersist', entity: Quotation::class)]
class PostPersistQuotation
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PromoCodeValidator $validator,
        private MailerInterface $mailer
    ) {}

    public function prePersist(Quotation $quotation, PrePersistEventArgs $args): void
    {
        $prefix = $quotation->getCurrency() === "EUR" ? "FR" : "MA";

        $lastQuotation = $this->entityManager->getRepository(PartnerRequest::class)
            ->createQueryBuilder('q')
            ->orderBy('q.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        // FR+mois+IN+année(2025)+ ordre client

        $lastId = $lastQuotation ? $lastQuotation->getId() : 0;
        $partOne = ReferenceGenerator::generate(0, 'month');
        $partTwo = ReferenceGenerator::generate(0, 'month', 'fullyear');
        $reference =  $prefix . $partOne . 'IN' .  $partTwo . $lastId + 1;
        $quotation->setReference($reference);
        $shipping = $quotation->getShipping();

        // dd($shipping);

        $totalHT = 0;
        $totalQuantity = count($quotation->getQuotationItems());
        foreach ($quotation->getQuotationItems() as $item) {
            $totalHT += $item->getPrice() * $item->getQuantity();
            // $totalQuantity += $item->getQuantity();
        }

        $tva = $quotation->getTva();
        $totalTTC = ($totalHT * (1 + $tva / 100)) + $shipping;

        $quotation->setTotalHT($totalHT);
        $quotation->setQuantity($totalQuantity);
        $quotation->setTotalTTC($totalTTC);

        $this->entityManager->flush();
    }

    public function postPersist(Quotation $quotation, PostPersistEventArgs $args): void {}


    public function preUpdate(Quotation $quotation, PreUpdateEventArgs $args): void {}

    public function postUpdate(Quotation $quotation, PostUpdateEventArgs $args): void {}
}
