<?php

namespace App\Controller;

use App\Entity\ContactRequest;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ContactRequestController extends AbstractController
{
    public function __construct(protected EntityManagerInterface $entityManager)
    {
        $entityManager = $this->entityManager;
    }


    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/total-emails', name: 'total_emails', methods: ['GET'])]
    public function findTotalEmails(): Response
    {
        $totalEmails = $this->entityManager->getRepository(ContactRequest::class)->findTotalEmails();

        return $this->json([
            'totalEmails' => $totalEmails,
        ]);
    }
}
