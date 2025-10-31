<?php

namespace App\EventListener\OfflineOrder;

use App\Entity\OfflineOrder;
use App\Services\PromoCodeValidator;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

#[AsEntityListener(event: Events::postPersist, method: 'postPersist', entity: OfflineOrder::class)]
class PostPersistOfflineOrder
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PromoCodeValidator $validator,
        private MailerInterface $mailer
    ) {}

    public function postPersist(OfflineOrder $order, PostPersistEventArgs $args): void
    {
        // $admin = 'noreply.smtp@argori.com';
        $admin = 'info@argori.com';
        $userEmail = $order->getEmail();

        $userMail = (new TemplatedEmail())
            ->from(new Address($admin, 'Argori'))
            ->to($userEmail)
            ->htmlTemplate("emails/order/order_confirmation_offline.html.twig")
            ->subject('Confirmation de votre commande')
            ->context([
                'order' => $order
            ]);

        $this->mailer->send($userMail);

        $adminEmail = (new TemplatedEmail())
            ->from(new Address($admin, 'Argori'))
            ->to($admin)
            ->htmlTemplate("emails/order/admin_offline_order_notification.html.twig")
            ->subject('Nouvelle commande reçue')
            ->context([
                'order' => $order
            ]);

        $this->mailer->send($adminEmail);
    }
}
