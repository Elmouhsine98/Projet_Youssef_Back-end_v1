<?php

namespace App\Controller;

use App\Entity\NewsEmail;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

class NewsEmailController extends AbstractController
{
    public function __construct(protected EntityManagerInterface $entityManager)
    {
        $entityManager = $this->entityManager;
    }


    #[Route('api/check-news-email/{email}', name: 'check_news_email', methods: ['GET'])]
    public function checkNewsEmail(string $email): JsonResponse
    {
        $newsemail = $this->entityManager->getRepository(NewsEmail::class)->findOneBy(['email' => $email]);

        return new JsonResponse(['found' => $newsemail !== null]);
    }
}
