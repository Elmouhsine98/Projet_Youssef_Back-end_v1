<?php

// src/EventListener/Order/PostPersistOrder.php
namespace App\EventListener\Order;

use App\Entity\Order;
use App\Entity\User;
use App\Entity\UserPromoCode;
use App\Services\PromoCodeValidator;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\Events;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

#[AsEntityListener(event: Events::postPersist, method: 'postPersist', entity: Order::class)]
class PostPersistOrder
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PromoCodeValidator $validator,
        private MailerInterface $mailer
    ) {}

    public function postPersist(Order $order, PostPersistEventArgs $args): void
    {
        $promoCode = $order->getPromoCode();
        $user = $order->getUser();

        $admin = 'info@argori.com';
        // $admin = 'noreply.smtp@argori.com';
        $userEmail = $user->getEmail();

        if ($promoCode && $user) {

            $this->validator->validate($user, $promoCode);

            $userPromoCode = new UserPromoCode();
            $userPromoCode->setUser($user);
            $userPromoCode->setPromoCode($promoCode);

            try {
                $this->entityManager->persist($userPromoCode);
                $this->entityManager->flush();
            } catch (UniqueConstraintViolationException $e) {
                // Log the error or handle it as needed
                // $this->logger->error("Duplicate UserPromoCode: " . $e->getMessage());
            }
        }

        $userMail = (new TemplatedEmail())
            ->from(new Address($admin, 'Argori'))
            ->to($userEmail)
            ->htmlTemplate("emails/order/order_confirmation_email.html.twig")
            ->subject('Confirmation de votre commande')
            ->context([
                'order' => $order,
                'user' => $user
            ]);

        $this->mailer->send($userMail);

        $adminEmail = (new TemplatedEmail())
            ->from(new Address($admin, 'Argori'))
            ->to($admin)
            ->htmlTemplate("emails/order/admin_order_notification.html.twig")
            ->subject('Nouvelle commande reçue')
            ->context([
                'order' => $order,
                'user' => $user
            ]);

        // $this->mailer->send($adminEmail);
        if ($user instanceof User && $user->getWelcomeDiscount() !== 0) {
            $user->setWelcomeDiscount(0);
            $this->entityManager->persist($user);
            $this->entityManager->flush();
        }
    }
}
