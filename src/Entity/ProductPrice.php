<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\RangeFilter;
use App\Repository\ProductPriceRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use App\Filter\RecursiveDateFilter;
// use App\Filter\RecursiveRangeFilter;
use App\Filter\RecursiveSearchFilter;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: ProductPriceRepository::class)]
#[ORM\UniqueConstraint(name: "unique_product_country", columns: ["product_id", "country_id"])]
#[UniqueEntity(
    fields: ['product', 'country'],
    message: 'A product cannot have multiple prices in the same country.'
)]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
// #[ApiFilter(RecursiveRangeFilter::class, properties: [
//     'price'
// ])]
#[
    ApiResource(
        paginationClientItemsPerPage: true,
        operations: [
            new GetCollection(
                security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_PRODUCT_PRICES')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Get(
                security: "is_granted('ACCESS_ROUTE', 'SHOW_PRODUCT_PRICE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Post(
                security: "is_granted('ACCESS_ROUTE', 'ADD_PRODUCT_PRICE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Put(
                security: "is_granted('ACCESS_ROUTE', 'UPDATE_PRODUCT_PRICE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Delete(
                security: "is_granted('ACCESS_ROUTE', 'DELETE_PRODUCT_PRICE')",
                securityMessage: 'You are not authorized to access this resource.',
            )
        ]
    )
]
class ProductPrice
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["product:all"])]
    private ?int $id = null;

    #[ORM\Column]
    #[Groups(["product:all"])]
    private ?float $price = null;

    #[ORM\ManyToOne(inversedBy: 'productPrices')]
    #[Groups(["product:all"])]
    private ?Country $country = null;

    #[ORM\ManyToOne(inversedBy: 'productPrice')]
    private ?Product $product = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deletedAt = null;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPrice(): ?float
    {
        return $this->price;
    }

    public function setPrice(float $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getCountry(): ?Country
    {
        return $this->country;
    }

    public function setCountry(?Country $country): static
    {
        $this->country = $country;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(?\DateTimeImmutable $deletedAt): static
    {
        $this->deletedAt = $deletedAt;

        return $this;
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
}
