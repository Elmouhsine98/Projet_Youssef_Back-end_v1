<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use App\Repository\OfflineOrderItemRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Delete;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;

#[ORM\Entity(repositoryClass: OfflineOrderItemRepository::class)]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    denormalizationContext: ['groups' => ['offlineorder:write']],
    normalizationContext: ['groups' => ['offlineOrderItem:all']],
    operations: [
        new GetCollection(
            security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_OFFLINE_ORDER_ITEMS')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Get(
            security: "is_granted('ACCESS_ROUTE', 'SHOW_OFFLINE_ORDER_ITEM')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Post(
            // security: "is_granted('ACCESS_ROUTE', 'ADD_OFFLINE_ORDER_ITEM')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Put(
            security: "is_granted('ACCESS_ROUTE', 'UPDATE_OFFLINE_ORDER_ITEM')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Delete(
            security: "is_granted('ACCESS_ROUTE', 'DELETE_OFFLINE_ORDER_ITEM')",
            securityMessage: 'You are not authorized to access this resource.',
        )
    ]
)]
class OfflineOrderItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["offlineOrder:all", "offlineorder:write", "offlineOrderItem:all"])]
    private ?int $id = null;

    #[ORM\Column]
    #[Groups(["offlineOrder:all", "offlineorder:write", "offlineOrderItem:all"])]
    private ?int $quantity = null;

    #[ORM\Column]
    #[Groups(["offlineOrder:all", "offlineorder:write", "offlineOrderItem:all"])]
    private ?float $price = null;

    #[ORM\ManyToOne(inversedBy: 'offlineOrderItems')]
    private ?OfflineOrder $offlineOrder = null;

    #[ORM\ManyToOne(inversedBy: 'offlineOrderItems')]
    #[Groups(["offlineOrder:all", "offlineorder:write", "offlineOrderItem:all"])]
    private ?Product $product = null;

    #[ORM\ManyToOne(inversedBy: 'offlineOrderItems')]
    #[Groups(["offlineOrder:all", "offlineorder:write", "offlineOrderItem:all"])]
    private ?Pack $pack = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQuantity(): ?int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): self
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getPrice(): ?float
    {
        return $this->price;
    }

    public function setPrice(float $price): self
    {
        $this->price = $price;

        return $this;
    }

    public function getOfflineOrder(): ?OfflineOrder
    {
        return $this->offlineOrder;
    }

    public function setOfflineOrder(?OfflineOrder $offlineOrder): self
    {
        $this->offlineOrder = $offlineOrder;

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

    public function getPack(): ?Pack
    {
        return $this->pack;
    }

    public function setPack(?Pack $pack): self
    {
        $this->pack = $pack;

        return $this;
    }
}
