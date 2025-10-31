<?php

namespace App\State\Provider;

use ApiPlatform\State\ProviderInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\ItemInterface;
use ApiPlatform\Metadata\Operation;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class CategoryProvider implements ProviderInterface
{
    public function __construct(
        private CacheInterface $categoryCache,

        #[Autowire(service: 'api_platform.doctrine.orm.state.collection_provider')]
        private ProviderInterface $collectionProvider,

        private NormalizerInterface $normalizer,
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        return $this->categoryCache->get('category_cache', function (ItemInterface $item) use ($operation, $uriVariables, $context) {
            $item->expiresAfter(3600);

            $categories = $this->collectionProvider->provide($operation, $uriVariables, $context);

            $categoriesArray = iterator_to_array($categories);

            $normalized = array_map(
                fn($cat) => $this->normalizer->normalize($cat, 'json', $context),
                $categoriesArray
            );

            return $normalized;
        });
    }
}


// class CategoryProvider implements ProviderInterface
// {
//     public function __construct(
//         private CacheInterface $categoryCache,
//         #[Autowire(service: 'api_platform.doctrine.orm.state.collection_provider')]
//         private ProviderInterface $collectionProvider,
//         private SerializerInterface $serializer,
//     ) {}

//     public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
//     {
//         // Récupérer du cache ou sérialiser puis désérialiser (pour éviter les Closures)
//         $json = $this->categoryCache->get('category_cache', function (ItemInterface $item) use ($operation, $uriVariables, $context) {
//             $item->expiresAfter(3600);
//             $rawData = $this->collectionProvider->provide($operation, $uriVariables, $context);

//             // Sérialisation en JSON avant mise en cache
//             return $this->serializer->serialize($rawData, 'json', ['groups' => ['category:read']]);
//         });

//         // Désérialisation en objets (ou tu peux retourner le JSON directement)
//         return $this->serializer->deserialize($json, 'App\Entity\Category[]', 'json');
//     }
// }
// class CategoryProvider implements ProviderInterface
// {
//     public function __construct(
//         private CacheInterface $categoryCache,
//         #[Autowire(service: 'api_platform.doctrine.orm.state.collection_provider')]
//         private ProviderInterface $collectionProvider,
//     ) {}

//     public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
//     {
//         return $this->categoryCache->get('category_cache', function (ItemInterface $item) use ($operation, $uriVariables, $context) {
//             $item->expiresAfter(3600);
//             return $this->collectionProvider->provide($operation, $uriVariables, $context);
//         });
//     }
// }

// class CategoryProvider implements ProviderInterface
// {
//     public function __construct(
//         private CacheInterface $categoryCache,
//         #[Autowire(service: 'api_platform.doctrine.orm.state.item_provider')]
//         private ProviderInterface $itemProvider,
//     ) {
        
//     }

//     public function provide(Operation $operation, array $uriVariables = [], array $context = []):  object|array|null
//     {
//         $item = $this->categoryCache->get('category_cache', function (ItemInterface $item) use($operation, $uriVariables, $context) : mixed {
//             $item->expiresAfter(3600);

//             $data = $this->itemProvider->provide($operation, $uriVariables, $context);

//             return $data;
//         });

//         return $item;
//     }
// }
