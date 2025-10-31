<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\Reviews;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\ORM\EntityManagerInterface;

class ReviewsController extends AbstractController
{
    public function __construct(protected EntityManagerInterface $entityManager)
    {
        $entityManager = $this->entityManager;
    }


    public function __invoke(Request $request): Reviews
    {
        $reviews = new Reviews();

        $reviews->setRating($request->request->get('rating'));
        $reviews->setMessage($request->request->get('message'));
        $reviews->setStatus($request->request->get('status'));
        $reviews->setCreatedAt($request->request->get('createdAt'));

        $user = $this->entityManager->getRepository(User::class)->find($request->request->get('user'));
        $reviews->setUser($user);

        $product = $this->entityManager->getRepository(Product::class)->find($request->request->get('product'));
        $reviews->setProduct($product);

        $this->entityManager->flush();

        return $reviews;
    }


    #[Route('api/reviews/product_id/{product_id}', name: 'findReviewsBy_Product', methods: ['GET'])]
    public function findReviewsByProduct($product_id)
    {
        $reviews = $this->entityManager->getRepository(Reviews::class)->findReviewsByProduct($product_id);

        if (!$reviews) {
            return $this->json([
                'message' => "Not Found",
            ]);
        } else {
            return $this->json([
                'reviews' => $reviews
            ]);
        }
    }

    #[Route('api/reviews/pack_id/{pack_id}', name: 'findReviewsBy_pack', methods: ['GET'])]
    public function findReviewsByPack($pack_id)
    {
        $reviews = $this->entityManager->getRepository(Reviews::class)->findReviewsByPack($pack_id);

        if (!$reviews) {
            return $this->json([
                'message' => "Not Found",
            ]);
        } else {
            return $this->json([
                'reviews' => $reviews
            ]);
        }
    }

    #[Route('api/check-product-reviews/product/{product_id}/user/{user_id}', name: 'findReviewsByProductAndUser', methods: ['GET'])]
    public function findReviewsByProductAndUser($product_id, $user_id)
    {
        $reviews = $this->entityManager->getRepository(Reviews::class)->findReviewsByProductAndUser($product_id, $user_id);

        if (!$reviews) {
            return $this->json([
                'message' => "Not Found",
            ]);
        } else {
            return $this->json([
                'message' => "Found"
            ]);
        }
    }

    #[Route('api/check-pack-reviews/pack/{pack_id}/user/{user_id}', name: 'findReviewsByPackAndUser', methods: ['GET'])]
    public function findReviewsByPackAndUser($pack_id, $user_id)
    {
        $reviews = $this->entityManager->getRepository(Reviews::class)->findReviewsByPackAndUser($pack_id, $user_id);

        if (!$reviews) {
            return $this->json([
                'message' => "Not Found",
            ]);
        } else {
            return $this->json([
                'message' => "Found"
            ]);
        }
    }

    #[Route('api/user-reviews/user/{user_id}', name: 'findReviewsByUser', methods: ['GET'])]
    public function findReviewsByUser($user_id)
    {
        $reviews = $this->entityManager->getRepository(Reviews::class)->findReviewsByUser($user_id);

        if (!$reviews) {
            return $this->json([
                'reviews' => $reviews,
                'message' => "Not Found",
            ]);
        } else {
            return $this->json([
                'reviews' => $reviews
            ]);
        }
    }

}
