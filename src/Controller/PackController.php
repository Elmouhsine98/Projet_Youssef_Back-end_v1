<?php

namespace App\Controller;

use App\Entity\Pack;
use App\Entity\PackItem;
use App\Entity\Product;
use App\Services\PackService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PackController extends AbstractController
{
    public function __construct(
        protected EntityManagerInterface $entityManager,
        protected PackService $packService
    ) {}

    public function __invoke(Request $request): Response
    {
        try {
            $this->packService->createPack($request);
            return new Response('Pack added successfully', Response::HTTP_CREATED);
        } catch (Exception $e) {
            return $this->json(
                ['error' => $e->getMessage()],
                Response::HTTP_BAD_REQUEST
            );
        }
    }

    public function __invokePUT(Request $request, int $id): Response
    {
        try {
            $this->packService->updatePack($request, $id);
            return new Response('pack updated successfully', Response::HTTP_OK);
        } catch (Exception $e) {
            return $this->json(
                ['error' => $e->getMessage()],
                $e->getCode() === 404 ? Response::HTTP_NOT_FOUND : Response::HTTP_BAD_REQUEST
            );
        }
    }

    // #[Route('/api/packs/{id}', name: 'get_pack', methods: ['GET'])]
    // public function getPack(int $id): Response
    // {
    //     $pack = $this->packService->getPack($id);
    //     if (!$pack) {
    //         return $this->json(['error' => 'Pack not found'], Response::HTTP_NOT_FOUND);
    //     }

    //     return $this->json($pack, Response::HTTP_OK, [], ['groups' => 'pack:all']);
    // }


    #[Route('api/pack-id/uniq_id/{uniqId}', name: 'pack_id', methods: ['GET'])]
    public function findPackIdByUniqId($uniqId): Response
    {
        $pack = $this->entityManager->getRepository(Pack::class)->findPackIdByUniqId($uniqId);

        return $this->json([
            'packId' => $pack,
        ]);
    }


    #[Route('api/active-pack', name: 'active_pack', methods: ['GET'])]
    public function findActivePacks(): Response
    {
        $pack = $this->entityManager->getRepository(Pack::class)->findActivePacks();

        return $this->json(json_decode($pack));
    }


    #[Route('api/populare-packs/{max}', name: 'populare_packs', methods: ['GET'])]
    public function findPopularePacks(int $max): Response
    {
        $popularePacks = $this->entityManager->getRepository(Pack::class)->findPopularePacks($max);

        return $this->json(json_decode($popularePacks));
    }

    #[Route('api/total-packs', name: 'total_packs', methods: ['GET'])]
    public function getPacks(): Response
    {
        $totalPacks = $this->entityManager->getRepository(Pack::class)->getPacks();

        return $this->json([
            'total_packs' => $totalPacks,
        ]);
    }

    #[Route('api/packs-by-ids', name: 'packs_by_ids', methods: ['POST'])]
    public function findPacksByIds(Request $request): Response
    {
        $content = $request->getContent();
        $data = json_decode($content, true);

        if (!is_array($data) || empty($data)) {
            throw new BadRequestHttpException('Invalid JSON data');
        }

        $packIds = array_map('intval', $data);

        $packs = $this->entityManager->getRepository(Pack::class)->findPacksByIds(['uniqId' => $packIds]);

        return $this->json($packs);
    }

    // ------------ check slug

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/check-pack-by-slug/{slug}', name: 'check_pack_by_slug', methods: ['GET'])]
    public function checkPackBySlug(string $slug): Response
    {
        $pack = $this->entityManager->getRepository(Pack::class)->findPackBySlug($slug);
        $pk = json_decode($pack, true);

        if (!$pk) {
            return $this->json([
                'message' => "Not Found",
            ]);
        } else {
            return $this->json([
                'message' => "Found",
            ]);
        }
    }

    #[IsGranted('ROLE_ADMIN', message: 'You are not authorized to access this resource.')]
    #[Route('api/check-pack-by-sid/{id}/{slug}', name: 'check_pack_by_sid', methods: ['GET'])]
    public function findPackByIdSlug(int $id, string $slug): Response
    {
        $pack = $this->entityManager->getRepository(Pack::class)->findPackByIdSlug($id, $slug);
        $pk = json_decode($pack, true);

        if (!$pk) {
            return $this->json([
                'message' => "Not Found",
            ]);
        } else {
            return $this->json([
                'message' => "Found",
            ]);
        }
    }
}
