<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use App\Repository\WishlistRepository;
use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Put;

#[ORM\Entity(repositoryClass: WishlistRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_WISHLISTS')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Get(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_WISHLIST')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Post(
            security: "is_granted('ACCESS_ROUTE', 'ADD_WISHLIST')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Put(
            security: "is_granted('ACCESS_ROUTE', 'UPDATE_WISHLIST')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Delete(
            security: "is_granted('ACCESS_ROUTE', 'DELETE_WISHLIST')",
            securityMessage: 'You are not authorized to access this resource.',
        )
    ]
)]
class Wishlist
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $ukey = null;

    #[ORM\Column(nullable: true)]
    private ?int $product = null;

    #[ORM\Column(nullable: true)]
    private ?float $price = null;

    #[ORM\Column(nullable: true)]
    private ?float $originPrice = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $itemtype = null;

    #[ORM\Column(name: "createdAt", type: "datetime", nullable: true)]
    private $createdAt;

    #[ORM\Column(name: "updatedAt", type: "datetime", nullable: true)]
    private $updatedAt;


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUkey(): ?string
    {
        return $this->ukey;
    }

    public function setUkey(?string $ukey): self
    {
        $this->ukey = $ukey;

        return $this;
    }

    public function getProduct(): ?int
    {
        return $this->product;
    }

    public function setProduct(?int $product): self
    {
        $this->product = $product;

        return $this;
    }

    public function getPrice(): ?float
    {
        return $this->price;
    }

    public function setPrice(?float $price): self
    {
        $this->price = $price;

        return $this;
    }

    public function getOriginPrice(): ?float
    {
        return $this->originPrice;
    }

    public function setOriginPrice(?float $originPrice): self
    {
        $this->originPrice = $originPrice;

        return $this;
    }

    public function getItemtype(): ?string
    {
        return $this->itemtype;
    }

    public function setItemtype(?string $itemtype): self
    {
        $this->itemtype = $itemtype;

        return $this;
    }

    public function getCreatedAt(): ?DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?DateTimeInterface $timestamp): self
    {
        $this->createdAt = $timestamp;
        return $this;
    }

    public function getUpdatedAt(): ?DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?DateTimeInterface $timestamp): self
    {
        $this->updatedAt = $timestamp;
        return $this;
    }
}
