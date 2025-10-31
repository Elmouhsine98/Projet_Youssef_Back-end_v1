<?php

namespace App\EventListener\Bulk;

use App\Entity\PartnerRequest;
use App\Entity\Bulk;
use App\Services\GeolocationService;
use App\Services\PromoCodeValidator;
use App\Services\BulkInvoiceDataBuilder;
use App\Utils\ReferenceGenerator;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use App\Services\BulkProductInvoiceGeneratorService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;

#[AsEntityListener(event: Events::preUpdate, method: 'preUpdate', entity: Bulk::class)]
#[AsEntityListener(event: Events::postUpdate, method: 'postUpdate', entity: Bulk::class)]
#[AsEntityListener(event: Events::postPersist, method: 'postPersist', entity: Bulk::class)]
#[AsEntityListener(event: Events::prePersist, method: 'prePersist', entity: Bulk::class)]
class PostPersistBulk
{
    private ?array $countryInfo = null;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private PromoCodeValidator $validator,
        private MailerInterface $mailer,
        private BulkInvoiceDataBuilder $invoiceDataBuilder,
        private GeolocationService $geolocationService,
        private BulkProductInvoiceGeneratorService $invoiceGenerator,
        private Environment $twig,
        private RequestStack $requestStack,
    ) {}

    public function prePersist(Bulk $bulk, PrePersistEventArgs $args): void {}

    public function postPersist(Bulk $bulk, PostPersistEventArgs $args): void
    {
        // ✅ Génération de la référence
        $lastBulk = $this->entityManager->getRepository(PartnerRequest::class)
            ->createQueryBuilder('q')
            ->orderBy('q.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        $lastId = $lastBulk ? $lastBulk->getId() : 0;
        $reference = ReferenceGenerator::generate(0, 'day', 'month', 'year') . '_' . $lastId + 1;
        $bulk->setReference($reference);

        $this->entityManager->flush();

        $request = $this->requestStack->getCurrentRequest();

        if (!$request) {
            $request = new Request();
            $countryCode = "FR";
        }

        $this->countryInfo ??= $this->geolocationService->lookup($request);
        $countryCode = $this->countryInfo['code'] ?? "FR";

        $response = $this->invoiceDataBuilder->build($request, $bulk->getId(), $countryCode);
        if (!is_array($response)) {
            return;
        }

        extract($response); // donne $dataFr, $dataEn, $countryCode, $bulk

        // ✅ Générer le PDF
        $pdfContent = $this->invoiceGenerator->generateBulkProductInvoice(
            $dataFr,
            $dataEn,
            $countryCode,
            $bulk
        );

        // ✅ Générer le corps HTML du mail
        $htmlBody = $this->twig->render('bulk/bulk_invoice_email.html.twig', [
            'bulk' => $bulk
        ]);

        // $bulk->getEmail() si dispo

        // ✅ Envoi de l’email
        $email = (new TemplatedEmail())
            ->from(new Address('info@argori.com', 'Argori'))
            ->to($bulk->getEmail())
            // ->to($userEmail)
            ->subject('Demande B2B – Devis personnalisé')
            ->html($htmlBody)
            ->attach(
                $pdfContent,
                'devis_' . $bulk->getFirstName() . '_' . $bulk->getLastName() . '.pdf',
                'application/pdf'
            );

        $this->mailer->send($email);
    }

    public function preUpdate(Bulk $bulk, PreUpdateEventArgs $args): void {}

    public function postUpdate(Bulk $bulk, PostUpdateEventArgs $args): void {}
}
