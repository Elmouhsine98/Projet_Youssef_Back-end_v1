<?php

namespace App\Serializer\Normalizer;

use App\Entity\Pack;
use App\Entity\ProductTranslate;
use App\Services\GeolocationService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;

class PackNormalizer implements NormalizerInterface
{
    private const DEFAULT_LANGUAGE = 'fr';
    private const DEFAULT_COUNTRY = 'FR';
    private const CIRCULAR_REF_LIMIT = 2;

    private ObjectNormalizer $normalizer;
    private RequestStack $requestStack;
    private ?Request $request;
    private array $requestParams;
    private ?array $countryInfo = null;

    public function __construct(
        ObjectNormalizer $normalizer,
        RequestStack $requestStack,
        private GeolocationService $geolocationService,
        private AuthorizationCheckerInterface $authorizationChecker
    ) {
        $this->normalizer = $normalizer;
        $this->requestStack = $requestStack;
        $this->request = $this->requestStack->getCurrentRequest();
        $this->requestParams = $this->request?->query->all() ?? [];
    }

    public function getSupportedTypes(?string $format): array
    {
        return [Pack::class => true];
    }

    public function supportsNormalization($data, ?string $format = null): bool
    {
        return $data instanceof Pack;
    }

    public function normalize($object, ?string $format = null, array $context = [])
    {
        $context = $this->initContext($context);
        $this->countryInfo ??= $this->geolocationService->lookup($this->request);

        $this->setCountryCode();
        $asAdmin = $this->requestParams['as_admin'] ?? 'false';

        $data = $this->normalizer->normalize($object, $format, $context);

        $this->filterTranslations($data);
        $this->addLabels($object, $data);

        $data['geoInfo'] = $this->countryInfo;
        $data['packItems'] = $this->normalizePackItems($object, $context, $format);

        if ($asAdmin !== 'true') {
            $this->filterPrices($data);

            // $this->addAdminData($object, $data);
        }

        // $data['packImages'] = $this->getPackImages($object, $context, $format);

        // Get language parameters from request
        $languageId = $this->requestParams['language_id'] ?? null;
        $languageCode = $this->requestParams['language_code'] ?? null;

        // Add filtered pack images
        $data['packImages'] = $this->getLanguageSpecificPackImages(
            $object,
            $context,
            $format,
            $languageId,
            $languageCode
        );

        // Add VAT (20%) to productPrice[0] for display
        if (!empty($data['packPrice'][0]['price'])) {
            $data['packPrice'][0]['price'] = round($data['packPrice'][0]['price'] * 1.2, 2);
        }

        $this->handlePromotions($object, $data, $context, $format);


        return $data;
    }

    private function handlePromotions(Pack $pack, array &$data, array $context, string $format): void
    {
        if (!$pack->getPromotions()->isEmpty()) {
            $promotion = $this->getValidPromotion($pack->getPromotions());
            $this->addPromotionData($promotion, $data, $context, $format);
        }
    }

    private function getValidPromotion($promotions): ?object
    {
        $now = new \DateTimeImmutable();
        $countryId = $this->requestParams['country_id'] ?? null;
        $countryCode = $this->requestParams['country_code'] ?? null;

        foreach ($promotions as $promotion) {
            if (!$this->isPromotionValid($promotion, $countryId, $countryCode, $now)) {
                continue;
            }
            return $promotion;
        }
        return null;
    }

    private function isPromotionValid(object $promotion, ?string $countryId, ?string $countryCode, \DateTimeImmutable $now): bool
    {
        $country = $promotion->getCountry();
        if (!$country) return false;

        $countryMatch = $countryId ? $country->getId() == $countryId : $country->getCode() === $countryCode;

        $startValid = !$promotion->getStartAt() || $promotion->getStartAt() <= $now;
        $endValid = !$promotion->getEndAt() || $promotion->getEndAt() >= $now;

        return $countryMatch && $startValid && $endValid;
    }

    private function addPromotionData(?object $promotion, array &$data, array $context, string $format): void
    {
        if (!$promotion) {
            $data['promotionPrice'] = null;
            $data['promotion'] = null;
            return;
        }

        $originalPrice = $data['packPrice'][0]['price'] ?? null;
        $data['promotionPrice'] = $this->calculatePromotionPrice($promotion, $originalPrice);
        $data['promotion'] = $this->normalizer->normalize($promotion, $format, $context);
    }

    private function calculatePromotionPrice(object $promotion, ?float $originalPrice): ?float
    {
        if ($promotion->getPrice() !== null) {
            return $promotion->getPrice();
        }
        if ($originalPrice && $promotion->getDiscount() !== null) {
            return $originalPrice - ($originalPrice * $promotion->getDiscount() / 100);
        }
        return null;
    }

    private function initContext(array $context): array
    {
        $context['circular_reference_limit'] = ($context['circular_reference_limit'] ?? 0) + 1;

        if ($context['circular_reference_limit'] > self::CIRCULAR_REF_LIMIT) {
            return $context;
        }

        $context[AbstractNormalizer::CIRCULAR_REFERENCE_HANDLER] ??= fn($obj) => $obj->getId();
        return $context;
    }

    private function setCountryCode(): void
    {
        $countryCode = $this->requestParams['country_code'] ?? $this->countryInfo['code'];
        $this->request?->query->set('country_code', $countryCode);
        $this->requestParams['country_code'] = $countryCode;
    }

    private function filterTranslations(array &$data): void
    {
        $this->filterEntityData(
            $data,
            'packTranslates',
            $this->requestParams['language_id'] ?? null,
            $this->requestParams['language_code'] ?? null,
            'language',
            self::DEFAULT_LANGUAGE
        );
    }

    private function filterPrices(array &$data): void
    {
        $this->filterEntityData(
            $data,
            'packPrice',
            $this->requestParams['country_id'] ?? null,
            $this->requestParams['country_code'] ?? null,
            'country',
            self::DEFAULT_COUNTRY
        );
    }

    private function filterEntityData(
        array &$data,
        string $entityKey,
        ?string $id,
        ?string $code,
        string $targetKey,
        ?string $fallbackCode
    ): void {
        if (empty($data[$entityKey])) return;

        $filterFn = $this->createFilterFn($targetKey, $id, $code, $fallbackCode);
        $filtered = array_values(array_filter($data[$entityKey], $filterFn));

        if ($filtered || !$fallbackCode) {
            $data[$entityKey] = $filtered;
            return;
        }

        $fallbackFilter = fn($item) => ($item[$targetKey]['code'] ?? null) === $fallbackCode;
        $data[$entityKey] = array_values(array_filter($data[$entityKey], $fallbackFilter));
    }

    private function createFilterFn(string $targetKey, ?string $id, ?string $code, ?string $fallback): callable
    {
        return match (true) {
            !empty($id) => fn($item) => ($item[$targetKey]['id'] ?? null) == $id,
            !empty($code) => fn($item) => ($item[$targetKey]['code'] ?? null) === $code,
            default => fn($item) => ($item[$targetKey]['code'] ?? null) === $fallback
        };
    }

    private function addLabels(Pack $pack, array &$data): void
    {
        $data['label'] = $this->getLabelForPack(
            $pack,
            $this->requestParams['language_id'] ?? null,
            $this->requestParams['language_code'] ?? null
        );
    }

    private function normalizePackItems(Pack $pack, array $context, string $format): array
    {
        $normalizedItems = [];
        foreach ($pack->getPackItems() as $item) {
            $itemData = $this->normalizer->normalize($item, $format, $context);

            // Normalize nested product with translations
            if ($item->getProduct()) {
                $productContext = $this->createProductContext($context);
                $itemData['product'] = $this->normalizer->normalize(
                    $item->getProduct(),
                    $format,
                    $productContext
                );

                // Manually filter translations if not using ProductNormalizer
                if (isset($itemData['product']['productTranslates'])) {
                    $this->filterEntityData(
                        $itemData['product'],
                        'productTranslates',
                        $this->requestParams['language_id'] ?? null,
                        $this->requestParams['language_code'] ?? null,
                        'language',
                        self::DEFAULT_LANGUAGE
                    );
                }
            }

            // 2) Inside normalizePackItems(), AFTER you normalize the product and filter its productTranslates:
            if (isset($itemData['product']['productTranslates'])) {
                $this->filterEntityData(
                    $itemData['product'],
                    'productTranslates',
                    $this->requestParams['language_id'] ?? null,
                    $this->requestParams['language_code'] ?? null,
                    'language',
                    self::DEFAULT_LANGUAGE
                );
            }

            // ✅ Add parentSlug filtered by language used
            $itemData['product']['parentSlug'] = $this->resolveParentSlug(
                $item->getProduct(),
                $this->requestParams['language_id'] ?? null,
                $this->requestParams['language_code'] ?? null
            );


            $normalizedItems[] = $itemData;
        }
        return $normalizedItems;
    }

    // In App\Serializer\Normalizer\PackNormalizer

    // 1) Add this helper method anywhere in the class (e.g., below isMatchingTranslation)
    private function resolveParentSlug(object $product, ?string $languageId, ?string $languageCode): ?string
    {
        $parent = $product->getParent();
        if (!$parent) {
            return null;
        }

        // 1) Try explicit language match (id/code)
        foreach ($parent->getProductTranslates() as $translate) {
            if ($this->matchTranslation($translate, $languageId, $languageCode)) {
                return $translate->getSlug();
            }
        }

        // 2) Fallback to default language
        foreach ($parent->getProductTranslates() as $translate) {
            if ($translate->getLanguage()?->getCode() === self::DEFAULT_LANGUAGE) {
                return $translate->getSlug();
            }
        }

        // 3) Last resort: first available slug (if any)
        foreach ($parent->getProductTranslates() as $translate) {
            if ($translate->getSlug()) {
                return $translate->getSlug();
            }
        }

        return null;
    }


    private function createProductContext(array $context): array
    {
        return array_merge($context, [
            'groups' => ['product:all', 'productTranslate:all'],
            'circular_reference_limit' => 1
        ]);
    }

    private function normalizePackItemsOld(Pack $pack, array $context, string $format): array
    {
        $normalizedItems = [];
        foreach ($pack->getPackItems() as $item) {
            $itemData = $this->normalizer->normalize($item, $format, $context);

            // Normalize nested product
            if ($item->getProduct()) {
                $productContext = $this->createProductContext($context);
                $itemData['product'] = $this->normalizer->normalize(
                    $item->getProduct(),
                    $format,
                    $productContext
                );
            }

            $normalizedItems[] = $itemData;
        }
        return $normalizedItems;
    }

    private function createProductContextOld(array $context): array
    {
        $newContext = $context;
        $newContext['circular_reference_limit'] = 0;
        $newContext['groups'] = ['product:read'];
        return $newContext;
    }

    private function addAdminData(Pack $pack, array &$data): void
    {
        $data['admin'] = [
            'createdAt' => $pack->getCreatedAt(),
            'updatedAt' => $pack->getUpdatedAt()
        ];
    }

    private function getLabelForPack(Pack $pack, ?string $languageId, ?string $languageCode): string
    {
        foreach ($pack->getPackTranslates() as $translate) {
            if ($this->matchTranslation($translate, $languageId, $languageCode)) {
                return $translate->getTitle();
            }
        }

        // Fallback to default language
        foreach ($pack->getPackTranslates() as $translate) {
            if ($translate->getLanguage()->getCode() === self::DEFAULT_LANGUAGE) {
                return $translate->getTitle();
            }
        }

        return '';
    }

    private function matchTranslation($translate, ?string $languageId, ?string $languageCode): bool
    {
        $language = $translate->getLanguage();
        return ($languageId && $language->getId() == $languageId) ||
            ($languageCode && $language->getCode() === $languageCode);
    }

    private function getLanguageSpecificPackImages(
        Pack $pack,
        array $context,
        string $format,
        ?string $languageId,
        ?string $languageCode
    ): array {
        $images = [];
        $imageContext = $this->createImageContext($context);

        foreach ($pack->getPackItems() as $packItem) {
            if ($product = $packItem->getProduct()) {
                foreach ($product->getProductTranslates() as $translate) {
                    if ($this->isMatchingTranslation($translate, $languageId, $languageCode)) {
                        foreach ($translate->getProductImages() as $image) {
                            $images[] = $this->normalizer->normalize(
                                $image,
                                $format,
                                $imageContext
                            );
                        }
                    }
                }
            }
        }

        return array_unique($images, SORT_REGULAR);
    }

    private function isMatchingTranslation(
        ProductTranslate $translate,
        ?string $languageId,
        ?string $languageCode
    ): bool {
        $translationLanguage = $translate->getLanguage();

        // Check explicit matches first
        if ($languageId && $translationLanguage->getId() == $languageId) {
            return true;
        }
        if ($languageCode && $translationLanguage->getCode() === $languageCode) {
            return true;
        }

        // Fallback to default language if no matches
        if (!$languageId && !$languageCode) {
            return $translationLanguage->getCode() === self::DEFAULT_LANGUAGE;
        }

        return false;
    }

    private function getPackImagesGPT(Pack $pack, array $context, string $format): array
    {
        $images = [];
        $imageContext = $this->createImageContext($context);

        // Retrieve the desired language from query params
        $languageId = $this->requestParams['language_id'] ?? null;
        $languageCode = $this->requestParams['language_code'] ?? null;

        // Fallback to self::DEFAULT_LANGUAGE if neither languageId nor languageCode is given
        if (!$languageId && !$languageCode) {
            $languageCode = self::DEFAULT_LANGUAGE;
        }

        foreach ($pack->getPackItems() as $packItem) {
            $product = $packItem->getProduct();
            if (!$product) {
                continue;
            }
            // Check each translate of the product
            foreach ($product->getProductTranslates() as $translate) {
                // Include images ONLY if the translate's language matches
                if ($this->matchTranslation($translate, $languageId, $languageCode)) {
                    foreach ($translate->getProductImages() as $image) {
                        $images[] = $this->normalizer->normalize(
                            $image,
                            $format,
                            $imageContext
                        );
                    }
                }
            }
        }

        // De-duplicate the array if needed
        return array_unique($images, \SORT_REGULAR);
    }


    private function createImageContext(array $context): array
    {
        return array_merge($context, [
            'groups' => ['product:all', 'productTranslate:all'],
            'circular_reference_limit' => 1
        ]);
    }
}
