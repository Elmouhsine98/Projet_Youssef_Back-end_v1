<?php


namespace App\Controller;

use App\Entity\NewsEmail;
use App\Entity\OfflineOrder;
use App\Entity\Order;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mime\Address;
use Doctrine\ORM\EntityManagerInterface;
use App\Services\PriceFormatter;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class EmailController extends AbstractController
{
    public function __construct(protected EntityManagerInterface $entityManager)
    {
        $entityManager = $this->entityManager;
    }


    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route("/api/email-response", name: 'email_response', methods: ['POST'])]
    public function index(MailerInterface $mailer, Request $request)
    {
        try {
            $to = $request->request->get('email');
            $subject = $request->request->get('subject');
            $message = $request->request->get('message');

            $email = (new TemplatedEmail())
                ->from(new Address('noreply.smtp@argori.com', 'Argori'))
                ->to($to)
                ->text($message)
                ->subject($subject);

            $mailer->send($email);
        } catch (TransportExceptionInterface $th) {
            $th->getMessage();
        }

        return new Response("Email send avec succée");
    }


    #[IsGranted('ROLE_ENTITYNAME', message: 'You are not authorized to access this resource.')]
    #[Route("/api/admin-order-email", name: 'admin_order_mail', methods: ['POST'])]
    public function orderMail(MailerInterface $mailer, Request $request, PriceFormatter $priceFormatter)
    {
        try {
            $lastOrder = $this->entityManager->getRepository(Order::class)->findOneBy([], ['id' => 'DESC']);

            $admin = 'contact@argori.com';
            $user = $request->request->get('email');

            // ---------- Admin Email
            $email = (new TemplatedEmail())
                ->from(new Address('noreply.smtp@argori.com', 'Argori'))
                ->to($admin)
                ->htmlTemplate("order/admin-order-details.html.twig")
                ->subject('Nouvelle Commande')
                ->context([
                    'order' => $lastOrder,
                    'priceFormatter' => $priceFormatter,
                ]);

            $mailer->send($email);

            // ---------- User Email
            $userEmail = (new TemplatedEmail())
                ->from(new Address('noreply.smtp@argori.com', 'Argori'))
                ->to($user)
                ->htmlTemplate("order/user-order-details.html.twig")
                ->subject('Votre commande sur Argori a été reçue')
                ->context([
                    'order' => $lastOrder,
                    'priceFormatter' => $priceFormatter,
                ]);

            $mailer->send($userEmail);
        } catch (TransportExceptionInterface $th) {
            $th->getMessage();
        }

        return new Response("Email send avec succée");
    }

    #[IsGranted('ROLE_ENTITYNAME', message: 'You are not authorized to access this resource.')]
    #[Route("/api/offline-order-email", name: 'offline_order_mail', methods: ['POST'])]
    public function offlineOrderMail(MailerInterface $mailer, Request $request, PriceFormatter $priceFormatter)
    {
        try {
            $reference = $request->request->get('reference');
            $appUrl = $request->request->get('appUrl');

            $lastOrder = $this->entityManager->getRepository(OfflineOrder::class)->findOneBy(['reference' => $reference]);

            $admin = 'contact@argori.com';
            $user = $request->request->get('email');

            // ---------- Admin Email
            $email = (new TemplatedEmail())
                ->from(new Address('noreply.smtp@argori.com', 'Argori'))
                ->to($admin)
                ->htmlTemplate("offline_order/offline-admin-order-details.html.twig")
                ->subject('Nouvelle Commande')
                ->context([
                    'order' => $lastOrder,
                    'priceFormatter' => $priceFormatter,
                    'appUrl' => $appUrl,
                    'reference' => $reference,
                ]);

            $mailer->send($email);

            // ---------- User Email
            $userEmail = (new TemplatedEmail())
                ->from(new Address('noreply.smtp@argori.com', 'Argori'))
                ->to($user)
                ->htmlTemplate("offline_order/offline-user-order-details.html.twig")
                ->subject('Votre commande sur Argori a été reçue')
                ->context([
                    'order' => $lastOrder,
                    'priceFormatter' => $priceFormatter,
                    'appUrl' => $appUrl,
                    'reference' => $reference,
                ]);

            $mailer->send($userEmail);
        } catch (TransportExceptionInterface $th) {
            $th->getMessage();
        }

        return new Response("Email send avec succée");
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route("/api/send-news-email", name: 'news_email_', methods: ['GET'])]
    public function newsEmail(MailerInterface $mailer)
    {
        $allEmails = $this->entityManager->getRepository(NewsEmail::class)->findAll();

        foreach ($allEmails as $emailEntity) {
            $to = $emailEntity->getEmail();
            $subject = 'subject';
            $message = 'message';

            try {
                $email = (new TemplatedEmail())
                    ->from(new Address('noreply.smtp@argori.com', 'Argori'))
                    ->to($to)
                    ->text($message)
                    ->subject($subject);

                $mailer->send($email);
            } catch (TransportExceptionInterface $th) {
                return new Response("Failed to send email: " . $th->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        return new Response("Emails sent successfully");
    }

    #[Route("/api/send-email", name: 'email_response', methods: ['POST'])]
    public function TryEmail(MailerInterface $mailer)
    {
        try {
            $to = 'argori.info@gmail.com';
            $subject = 'This Is An Email Example';
            $message = 'This Is An Email Message';

            $email = (new TemplatedEmail())
                ->from(new Address('noreply.smtp@argori.com', 'Argori'))
                ->to($to)
                ->text($message)
                ->subject($subject);

            $mailer->send($email);
        } catch (TransportExceptionInterface $th) {
            $th->getMessage();
        }

        return new Response("Email send avec succée");
    }
}
