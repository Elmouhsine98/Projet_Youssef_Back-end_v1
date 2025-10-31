<?php

namespace App\Trait;

trait TranslationFilterTrait
{
    private static string $defaultLanguageCode = 'fr';

    /**
     * Pour les objets normalisés (tableaux)
     */
    protected function createTranslationArrayFilter(?string $languageId, ?string $languageCode): callable
    {
        if ($languageId) {
            return fn($t) => ($t['language']['id'] ?? null) == $languageId;
        }
        if ($languageCode) {
            return fn($t) => ($t['language']['code'] ?? null) === $languageCode;
        }
        return fn($t) => false;
    }

    /**
     * Pour les entités (objets)
     */
    protected function createTranslationObjectFilter(?string $languageId, ?string $languageCode): callable
    {
        if ($languageId) {
            return fn($t) => $t->getLanguage()?->getId() == $languageId;
        }
        if ($languageCode) {
            return fn($t) => $t->getLanguage()?->getCode() === $languageCode;
        }
        return fn($t) => false;
    }

    /**
     * Pour filtrer les traductions normalisées (array) avec fallback automatique
     */
    protected function filterNormalizedTranslations(array &$data, string $key, ?string $languageId, ?string $languageCode): void
    {
        if (!isset($data[$key]) || !is_array($data[$key])) {
            return;
        }

        if (!$languageId && !$languageCode) {
            $languageCode = self::$defaultLanguageCode;
        }

        $filterFn = $this->createTranslationArrayFilter($languageId, $languageCode);
        $filtered = array_values(array_filter($data[$key], $filterFn));

        if (empty($filtered)) {
            $fallbackFilter = fn($item) => ($item['language']['code'] ?? null) === self::$defaultLanguageCode;
            $filtered = array_values(array_filter($data[$key], $fallbackFilter));
        }

        $data[$key] = $filtered;
    }
}
