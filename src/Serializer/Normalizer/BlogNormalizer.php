<?php

namespace App\Serializer\Normalizer;

use App\Entity\Blog;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;

class BlogNormalizer implements NormalizerInterface
{
    private ObjectNormalizer $normalizer;
    private RequestStack $requestStack;

    public function __construct(
        ObjectNormalizer $normalizer,
        RequestStack $requestStack,
    ) {
        $this->normalizer = $normalizer;
        $this->requestStack = $requestStack;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            Blog::class => true,
        ];
    }

    public function supportsNormalization($data, string $format = null): bool
    {
        return $data instanceof Blog;
    }

    public function normalize($object, string $format = null, array $context = [])
    {
        //% Get the current request to access query parameters
        $request = $this->requestStack->getCurrentRequest();
        $languageId = $request?->query->get('language_id');
        $languageCode = $request?->query->get('language_code');

        //% Normalize the blog object
        $data = $this->normalizer->normalize($object, $format, $context);

        //% Filter the blogTranslates
        if (isset($data['blogTranslates'])) {
            $filteredTranslates = [];

            if ($languageId) {
                $filteredTranslates = array_values(array_filter(
                    $data['blogTranslates'],
                    function ($translate) use ($languageId) {
                        return isset($translate['language']['id']) && $translate['language']['id'] == $languageId;
                    }
                ));
            } elseif ($languageCode) {
                $filteredTranslates = array_values(array_filter(
                    $data['blogTranslates'],
                    function ($translate) use ($languageCode) {
                        return isset($translate['language']['code']) && $translate['language']['code'] == $languageCode;
                    }
                ));
            }

            //%fallback to 'en'
            if (empty($filteredTranslates) && ($languageCode || $languageId)) {
                $filteredTranslates = array_values(array_filter(
                    $data['blogTranslates'],
                    function ($translate) {
                        return isset($translate['language']['code']) && $translate['language']['code'] == 'en';
                    }
                ));
            } else {
                $data['blogTranslates'] = $data['blogTranslates'];
            }
        }

        return $data;
    }
}
