<?php

namespace App\EventListener;

use App\Entity\Product;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Doctrine\ORM\Event\PostUpdateEventArgs;

class ProductCacheListener
{
    public function __construct(
        private TagAwareCacheInterface $cache
    ) {}

    public function postUpdate(Product $product, PostUpdateEventArgs $args): void
    {
        // $this->cache->invalidateTags(['product_' . $product->getId()]);
    }
}
