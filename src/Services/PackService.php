<?php

namespace App\Services;

use App\Entity\Pack;
use App\Entity\PackItem;
use App\Entity\PackPrice;
use App\Entity\PackTranslate;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use App\Helpers\Helpers;
use App\Repository\PackRepository;
use App\Repository\PackTranslateRepository;
use App\Repository\PackPriceRepository;
use App\Repository\PackItemRepository;
use App\Services\GlobalService;
use App\Utils\SlugGenerator;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class PackService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private GlobalService $globalService,
        private PackRepository $packRepository,
        private PackTranslateRepository $packTranslateRepository,
        private PackPriceRepository $packPriceRepository,
        private PackItemRepository $packItemRepository,
        private ValidatorInterface $validator,
        private SlugGenerator $slugGenerator
    ) {}

    private function convertDataTypes(array $data): array
    {
        if (isset($data['itemsQuantity'])) {
            $data['itemsQuantity'] = (int)$data['itemsQuantity'];
        }
        if (isset($data['status'])) {
            $data['status'] = (bool)$data['status'];
        }

        if (isset($data['packPrices'])) {
            foreach ($data['packPrices'] as &$prices) {
                $prices['price'] = (float)$prices['price'];
            }
        }

        if (isset($data['packItems'])) {
            foreach ($data['packItems'] as &$items) {
                $items['quantity'] = (int)$items['quantity'];
            }
        }

        return $data;
    }

    private function handlePackTranslates(Pack $pack, array $translatesData, array $files = [], bool $isUpdate = false): void
    {
        foreach ($translatesData as $index => $translateData) {
            $packTranslate = null;

            if ($isUpdate && isset($translateData['id'])) {
                $packTranslate = $this->packTranslateRepository->find($translateData['id']);
                if (!$packTranslate) {
                    throw new Exception("PackTranslate with ID {$translateData['id']} not found");
                }
            } else {
                $packTranslate = new PackTranslate();
                $packTranslate->setPack($pack);
            }

            // Handle image file
            $fileData = $files[$index] ?? [];
            if (isset($fileData['image']) && $fileData['image'] instanceof UploadedFile) {
                $packTranslate->setImageFile($fileData['image']);
            }

            $this->globalService->UpdateEntityDenormalizer($packTranslate, $translateData, PackTranslate::class);
            $slug = $this->slugGenerator->generateSlug($translateData['title'],  PackTranslate::class);
            $packTranslate->setSlug($slug);

            $this->entityManager->persist($packTranslate);
        }
    }

    private function handlePackPrices(Pack $pack, array $pricesData, bool $isUpdate = false): void
    {
        foreach ($pricesData as $priceData) {
            $packPrice = null;

            if ($isUpdate && isset($priceData['id'])) {
                $packPrice = $this->packPriceRepository->find($priceData['id']);
                if (!$packPrice) {
                    throw new Exception("PackPrice with ID {$priceData['id']} not found");
                }
            } else {
                $packPrice = new PackPrice();
                $packPrice->setPack($pack);
            }

            $this->globalService->UpdateEntityDenormalizer($packPrice, $priceData, PackPrice::class);
            $this->entityManager->persist($packPrice);
        }
    }

    private function handlePackItems(Pack $pack, array $itemsData, bool $isUpdate = false): void
    {
        foreach ($itemsData as $itemData) {
            $packItem = null;

            if ($isUpdate && isset($itemData['id'])) {
                $packItem = $this->packItemRepository->find($itemData['id']);
                if (!$packItem) {
                    throw new Exception("PackItem with ID {$itemData['id']} not found");
                }
            } else {
                $packItem = new PackItem();
                $packItem->setPack($pack);
            }

            $this->globalService->UpdateEntityDenormalizer($packItem, $itemData, PackItem::class);
            $this->entityManager->persist($packItem);
        }
    }

    public function createPack(Request $request): Pack
    {
        $allParts = $request->request->all();
        $allParts = $this->convertDataTypes($allParts);
        $packTranslatesData = $allParts['packTranslates'] ?? [];
        $packPricesData = $allParts['packPrices'] ?? [];
        $packItemsData = $allParts['packItems'] ?? [];
        $itemsQuantity = count($allParts['packItems']);
        unset($allParts['packTranslates'], $allParts['packItems'], $allParts['packPrices']);

        $pack = $this->globalService->PersistEntityDenormalizer($allParts, Pack::class);

        $uniqueRef = 'PACK-' . date('ymd-His') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        $pack->setReference($uniqueRef);

        $pack->setItemsQuantity($itemsQuantity);

        $this->entityManager->persist($pack);

        $this->handlePackTranslates($pack, $packTranslatesData, $request->files->get('packTranslates') ?? []);
        $this->handlePackPrices($pack, $packPricesData);
        $this->handlePackItems($pack, $packItemsData);

        $this->entityManager->flush();
        return $pack;
    }

    public function updatePack(Request $request, int $packId): Pack
    {
        $pack = $this->packRepository->find($packId);
        if (!$pack) {
            throw new Exception("Pack not found");
        }

        $allParts = Helpers::parseMultipartFormData($request);
        $allParts = $this->convertDataTypes($allParts);

        $packTranslatesData = $allParts['packTranslates'] ?? [];
        $packPricesData = $allParts['packPrices'] ?? [];
        $packItemsData = $allParts['packItems'] ?? [];
        unset($allParts['packTranslates'], $allParts['packItems'], $allParts['packPrices']);

        $this->globalService->UpdateEntityDenormalizer($pack, $allParts, Pack::class);

        $this->handlePackTranslates(
            $pack,
            $packTranslatesData,
            $request->files->get('packTranslates') ?? [],
            true
        );
        $this->handlePackPrices($pack, $packPricesData, true);
        $this->handlePackItems($pack, $packItemsData, true);

        $this->entityManager->flush();
        return $pack;
    }
}
