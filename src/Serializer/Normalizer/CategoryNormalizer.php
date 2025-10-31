<?php

namespace App\Serializer\Normalizer;

use App\Entity\Category;
use App\Entity\Product;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

class CategoryNormalizer implements NormalizerInterface
{
    private const DEFAULT_LANGUAGE = 'fr';

    public function __construct(
        private ObjectNormalizer $normalizer,
        private RequestStack $requestStack,
        private EntityManagerInterface $entityManager,
        private TagAwareCacheInterface $cache
    ) {}

    public function getSupportedTypes(?string $format): array
    {
        return [Category::class => true];
    }

    public function supportsNormalization($data, ?string $format = null): bool
    {
        return $data instanceof Category;
    }

    public function normalize($object, ?string $format = null, array $context = [])
    {
        $request = $this->requestStack->getCurrentRequest();
        $asAdmin = $request?->query->get('as_admin', 'false');

        $data = $this->normalizer->normalize($object, $format, $context);

        if (isset($data['categoryTranslates'])) {
            // For non-admin users: filter translations with fallback
            if ($asAdmin !== 'true') {
                $this->filterTranslations($data, $request);
            }

            // Always include total products count
            $data['totalProducts'] = $this->getTotalProductsCount($data['id']);
        }

        return $data;
    }

    private function filterTranslations(array &$data, ?Request $request): void
    {
        $languageId = $request?->query->get('language_id');
        $languageCode = $request?->query->get('language_code');

        $filtered = $this->applyLanguageFilter(
            $data['categoryTranslates'],
            $languageId,
            $languageCode
        );

        // Apply EN fallback if no translations found
        if (empty($filtered)) { // Fixed syntax
            $filtered = $this->filterByLanguageCode(
                $data['categoryTranslates'],
                self::DEFAULT_LANGUAGE
            );
        }

        $data['categoryTranslates'] = array_values($filtered);
    }

    private function applyLanguageFilter(
        array $translations,
        ?string $languageId,
        ?string $languageCode
    ): array {
        if ($languageId) {
            return $this->filterByLanguageId($translations, $languageId);
        }
        if ($languageCode) {
            return $this->filterByLanguageCode($translations, $languageCode);
        }
        // Default to EN when no language specified
        return $this->filterByLanguageCode($translations, self::DEFAULT_LANGUAGE);
    }

    private function filterByLanguageId(array $translations, string $languageId): array
    {
        return array_filter(
            $translations,
            fn($t) => ($t['language']['id'] ?? null) == $languageId
        );
    }

    private function filterByLanguageCode(array $translations, string $languageCode): array
    {
        return array_filter(
            $translations,
            fn($t) => ($t['language']['code'] ?? null) === $languageCode
        );
    }

    private function getTotalProductsCount(int $categoryId): int
    {
        return $this->entityManager->getRepository(Product::class)
            ->findTotalProductByCategory($categoryId);
    }
}
