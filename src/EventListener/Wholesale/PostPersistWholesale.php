<?php

namespace App\EventListener\Wholesale;

use App\Entity\PartnerRequest;
use App\Entity\Wholesale;
use App\Services\GeolocationService;
use App\Services\PromoCodeValidator;
use App\Services\WholesaleInvoiceDataBuilder;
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
use App\Services\WholesaleProductInvoiceGeneratorService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;

#[AsEntityListener(event: Events::preUpdate, method: 'preUpdate', entity: Wholesale::class)]
#[AsEntityListener(event: Events::postUpdate, method: 'postUpdate', entity: Wholesale::class)]
#[AsEntityListener(event: Events::postPersist, method: 'postPersist', entity: Wholesale::class)]
#[AsEntityListener(event: Events::prePersist, method: 'prePersist', entity: Wholesale::class)]
class PostPersistWholesale
{
    private ?array $countryInfo = null;
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PromoCodeValidator $validator,
        private MailerInterface $mailer,
        private WholesaleInvoiceDataBuilder $invoiceDataBuilder,
        private GeolocationService $geolocationService,
        private WholesaleProductInvoiceGeneratorService $invoiceGenerator,
        private Environment $twig,
        private RequestStack $requestStack,
    ) {}

    public function prePersist(Wholesale $wholesale, PrePersistEventArgs $args): void {}

    public function postPersist(Wholesale $wholesale, PostPersistEventArgs $args): void
    {
        // ✅ Génération de la référence
        $lastWholesale = $this->entityManager->getRepository(PartnerRequest::class)
            ->createQueryBuilder('q')
            ->orderBy('q.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        $lastId = $lastWholesale ? $lastWholesale->getId() : 0;
        $reference = ReferenceGenerator::generate(0, 'day', 'month', 'year') . '_' . $lastId + 1;
        $wholesale->setReference($reference);

        $this->entityManager->flush();

        $request = $this->requestStack->getCurrentRequest();

        if (!$request) {
            // Fallback à une requête minimale
            $request = new Request();
            $countryCode = "FR";
        }

        // ✅ Construction des données facture (FR + EN)
        $this->countryInfo ??= $this->geolocationService->lookup($request);
        $countryCode = $this->countryInfo['code'] ?? "FR";

        $response = $this->invoiceDataBuilder->build($request, $wholesale->getId(), $countryCode);
        if (!is_array($response)) {
            return;
        }

        extract($response); // donne $dataFr, $dataEn, $countryCode, $wholesale

        // ✅ Générer le PDF
        $pdfContent = $this->invoiceGenerator->generateWholesaleProductInvoice(
            $dataFr,
            $dataEn,
            $countryCode,
            $wholesale
        );

        $htmlBody = $this->twig->render('wholesale/b2b_invoice_email.html.twig', [
            'wholesale' => $wholesale
        ]);


        // ✅ Envoi de l’email
        $email = (new TemplatedEmail())
            ->from(new Address('info@argori.com', 'Argori'))
            // ->to($userEmail)
            ->to($wholesale->getEmail())
            ->subject('Demande B2B – Devis personnalisé')
            ->html($htmlBody)
            ->attach(
                $pdfContent,
                'devis_' . $wholesale->getFirstName() . '_' . $wholesale->getLastName() . '.pdf',
                'application/pdf'
            );

        $this->mailer->send($email);
    }

    public function preUpdate(Wholesale $wholesale, PreUpdateEventArgs $args): void {}

    public function postUpdate(Wholesale $wholesale, PostUpdateEventArgs $args): void {}
}
