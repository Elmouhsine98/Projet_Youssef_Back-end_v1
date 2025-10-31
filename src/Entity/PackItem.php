<?php

namespace App\Entity;

use App\Repository\PackItemRepository;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use Symfony\Component\Serializer\Annotation\Groups;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;


#[ORM\Entity(repositoryClass: PackItemRepository::class)]
#[ApiResource(
    // normalizationContext: ['groups' => ['packItem:all']],
    operations: [
        new GetCollection(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_PACK_ITEMS')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Get(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_PACK_ITEM')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Post(
            security: "is_granted('ACCESS_ROUTE', 'ADD_PACK_ITEM')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Put(
            security: "is_granted('ACCESS_ROUTE', 'UPDATE_PACK_ITEM')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Delete(
            security: "is_granted('ACCESS_ROUTE', 'DELETE_PACK_ITEM')",
            securityMessage: 'You are not authorized to access this resource.',
        )
    ]
)]
class PackItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["pack:all", 'product:all'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'packItems')]
    // #[Groups(["pack:all", 'product:all'])]
    private ?Pack $pack = null;

    #[ORM\ManyToOne(inversedBy: 'packItems')]
    #[Groups(["pack:all"])]
    private ?Product $product = null;

    #[ORM\Column]
    #[Groups(["pack:all"])]
    private ?int $quantity = 1;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPack(): ?Pack
    {
        return $this->pack;
    }

    public function setPack(?Pack $pack): self
    {
        $this->pack = $pack;

        return $this;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function setProduct(?Product $product): self
    {
        $this->product = $product;

        return $this;
    }

    public function getQuantity(): ?int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }
}
