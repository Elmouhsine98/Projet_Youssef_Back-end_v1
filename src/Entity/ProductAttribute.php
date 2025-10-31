<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use App\Repository\ProductAttributeRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: ProductAttributeRepository::class)]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[
    ApiResource(
        operations: [
            new GetCollection(
                security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_PRODUCT_ATTRIBUTES')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Get(
                security: "is_granted('ACCESS_ROUTE', 'SHOW_PRODUCT_ATTRIBUTE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Post(
                security: "is_granted('ACCESS_ROUTE', 'ADD_PRODUCT_ATTRIBUTE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Put(
                security: "is_granted('ACCESS_ROUTE', 'UPDATE_PRODUCT_ATTRIBUTE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Delete(
                security: "is_granted('ACCESS_ROUTE', 'DELETE_PRODUCT_ATTRIBUTE')",
                securityMessage: 'You are not authorized to access this resource.',
            )
        ]
    )
]
class ProductAttribute
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["promotion:all", "product:all", "order:all", "offlineOrder:all", "offlineOrderItem:all"])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'productAttributes')]
    private ?Product $product = null;

    #[ORM\ManyToOne(inversedBy: 'productAttributes')]
    #[Groups(["promotion:all", "product:all", "order:all", "offlineOrder:all", "offlineOrderItem:all"])]
    private ?Attribute $attribute = null;


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function setProduct(?Product $product): static
    {
        $this->product = $product;

        return $this;
    }

    public function getAttribute(): ?Attribute
    {
        return $this->attribute;
    }

    public function setAttribute(?Attribute $attribute): static
    {
        $this->attribute = $attribute;

        return $this;
    }
}
