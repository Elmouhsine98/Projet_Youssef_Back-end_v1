<?php

namespace App\Serializer\Normalizer;

use App\Entity\Product;
use App\Services\GeolocationService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;

class ProductNormalizer implements NormalizerInterface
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
        $this->requestParams = $this->request?->query->all() ?? []; // Initial cache
    }

    public function getSupportedTypes(?string $format): array
    {
        return [Product::class => true];
    }

    public function supportsNormalization($data, ?string $format = null): bool
    {
        return $data instanceof Product;
    }

    public function normalize($object, ?string $format = null, array $context = [])
    {
        $context = $this->initContext($context);
        $this->countryInfo ??= $this->geolocationService->lookup($this->request);

        $this->setCountryCode();
        $asAdmin = $this->requestParams['as_admin'] ?? 'false';

        // dd($asAdmin);

        $data = $this->normalizer->normalize($object, $format, $context);

        // $this->filterTranslations($data);
        if ($asAdmin !== 'true') {
            $this->filterPrices($data);
            $this->filterTranslations($data);
        }

        // Add VAT (20%) to productPrice[0] for display
        if (!empty($data['productPrice'][0]['price'])) {
            $data['productPrice'][0]['price'] = round($data['productPrice'][0]['price'] * 1.2, 2);
        }

        $this->addLabels($object, $data);
        $data['geoInfo'] = $this->countryInfo;

        $leafProducts = $this->getLeafProducts($object);
        $data['child'] = $this->normalizeLeafProducts($leafProducts, $context, $format, $asAdmin);

        // dd($data);

        $this->handlePromotions($object, $data, $context, $format);

        return $data;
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
        $this->requestParams['country_code'] = $countryCode; // Sync cached params
    }

    private function filterTranslations(array &$data): void
    {
        $this->filterEntityData(
            $data,
            'productTranslates',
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
            'productPrice',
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
        if (empty($data[$entityKey]) || !is_array($data[$entityKey])) {
            return;
        }

        $filterFn = $this->createFilterFn($targetKey, $id, $code, $fallbackCode);
        $filtered = array_values(array_filter($data[$entityKey], $filterFn));

        if ($filtered || !$fallbackCode) {
            $data[$entityKey] = $filtered;
            return;
        }

        // Fallback filter
        $fallbackFilter = fn($item) => ($item[$targetKey]['code'] ?? null) === $fallbackCode;
        $data[$entityKey] = array_values(array_filter($data[$entityKey], $fallbackFilter));
    }

    private function createFilterFn(string $targetKey, ?string $id, ?string $code, ?string $fallback): callable
    {
        if ($id) {
            return fn($item) => ($item[$targetKey]['id'] ?? null) == $id;
        }
        if ($code) {
            return fn($item) => ($item[$targetKey]['code'] ?? null) === $code;
        }
        return fn($item) => ($item[$targetKey]['code'] ?? null) === $fallback;
    }

    private function addLabels(Product $product, array &$data): void
    {
        $data['label'] = $this->getLabelForProduct(
            $product,
            $this->requestParams['language_id'] ?? null,
            $this->requestParams['language_code'] ?? null
        );
    }

    private function normalizeLeafProducts(iterable $leafProducts, array $context, string $format, string $asAdmin): array
    {
        $normalized = [];
        $childContext = $this->createChildContext($context);

        foreach ($leafProducts as $leafProduct) {
            $childData = $this->normalizer->normalize($leafProduct, $format, $childContext);

            // $this->filterTranslations($childData);
            if ($asAdmin !== 'true') {
                $this->filterPrices($childData);
                $this->filterTranslations($childData);
            }

            if (!empty($childData['productPrice'][0]['price'])) {
                $childData['productPrice'][0]['price'] = round($childData['productPrice'][0]['price'] * 1.2, 2);
            }



            $childData['label'] = $this->getFullLabel($leafProduct);
            $childData['child'] = [];

            $this->handleLeafPromotions($leafProduct, $childData, $context, $format);

            $normalized[] = $childData;
        }

        return $normalized;
    }

    private function createChildContext(array $context): array
    {
        $newContext = $context;
        $newContext['circular_reference_limit'] = 0;
        return $newContext;
    }

    private function handlePromotions(Product $product, array &$data, array $context, string $format): void
    {
        if (!$product->getPromotions()->isEmpty()) {
            $promotion = $this->getValidPromotion($product->getPromotions());
            $this->addPromotionData($promotion, $data, $context, $format);
        }
    }

    private function handleLeafPromotions(Product $product, array &$data, array $context, string $format): void
    {
        if (!$product->getPromotions()->isEmpty()) {
            $promotion = $this->getValidPromotion($product->getPromotions());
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

        $originalPrice = $data['productPrice'][0]['price'] ?? null;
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

    private function getLeafProducts(Product $product): array
    {
        $leafProducts = [];
        $toCheck = [$product];

        while (!empty($toCheck)) {
            $current = array_shift($toCheck);
            if ($current->getChild()->isEmpty()) {
                $leafProducts[] = $current;
            } else {
                array_push($toCheck, ...$current->getChild());
            }
        }

        return $leafProducts;
    }

    private function getFullLabel(Product $product): string
    {
        $labels = [];
        $current = $product;

        while ($current) {
            $label = $this->getLabelForProduct(
                $current,
                $this->requestParams['language_id'] ?? null,
                $this->requestParams['language_code'] ?? null
            );
            if ($label) array_unshift($labels, $label);
            $current = $current->getParent();
        }

        return implode(' ', $labels);
    }

    private function getLabelForProduct(Product $product, ?string $languageId, ?string $languageCode): string
    {
        $translates = $product->getProductTranslates();
        $filterFn = $this->createTranslationFilter($languageId, $languageCode);

        foreach ($translates as $translate) {
            if ($filterFn($translate)) {
                return $translate->getTitle();
            }
        }

        // Fallback to default language
        foreach ($translates as $translate) {
            if ($translate->getLanguage()->getCode() === self::DEFAULT_LANGUAGE) {
                return $translate->getTitle();
            }
        }

        return '';
    }

    private function createTranslationFilter(?string $languageId, ?string $languageCode): callable
    {
        if ($languageId) {
            return fn($t) => $t->getLanguage()->getId() == $languageId;
        }
        if ($languageCode) {
            return fn($t) => $t->getLanguage()->getCode() === $languageCode;
        }
        return fn($t) => false;
    }
}
