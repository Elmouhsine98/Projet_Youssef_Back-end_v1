<?php

namespace App\EventListener\Contact;

use App\Entity\ContactRequest;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;

#[AsEntityListener(event: Events::postPersist, method: 'postPersist', entity: ContactRequest::class)]
class PostPersistContactRequest
{
    private  $adminEmail = 'noreply.smtp@argori.com';

    public function __construct(private MailerInterface $mailer) {}

    public function postPersist(ContactRequest $contactRequest, PostPersistEventArgs $args): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address($this->adminEmail, $contactRequest->getFullName()))
            // ->to($userEmail)
            ->to($this->adminEmail)
            ->subject('Nouvelle demande de contact')
            ->htmlTemplate("emails/contact/contact_request_admin.html.twig")
            ->context([
                'contactRequest' => $contactRequest
            ]);

        $this->mailer->send($email);
    }
}
