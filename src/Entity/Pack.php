<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use App\Controller\PackController;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use App\Repository\PackRepository;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: PackRepository::class)]
#[Vich\Uploadable]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiFilter(DateFilter::class, properties: [
    'startAt',
    'endAt'
])]
#[ApiResource(
    paginationClientItemsPerPage: true,
    normalizationContext: ['groups' => ['pack:all']],
    // denormalizationContext: ['groups' => ['pack:write']],
    operations: [
        new GetCollection(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_PACKS')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Get(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_PACK')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Post(
            deserialize: false,
            controller: PackController::class,
            // security: "is_granted('ACCESS_ROUTE', 'ADD_PACK')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Put(
            deserialize: false,
            controller: PackController::class . '::__invokePUT',
            // security: "is_granted('ACCESS_ROUTE', 'UPDATE_PACK')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Delete(
            security: "is_granted('ACCESS_ROUTE', 'DELETE_PACK')",
            securityMessage: 'You are not authorized to access this resource.',
        )
    ]
)]
class Pack
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['promotion:all', 'pack:all', 'review:all',  'offlineOrder:all', 'offlineOrderItem:all', 'order:all'])]
    private ?int $id = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['pack:all', 'review:all',  'offlineOrder:all', 'offlineOrderItem:all', 'order:all'])]
    private ?bool $status = null;

    #[ORM\OneToMany(mappedBy: 'pack', targetEntity: PackItem::class, cascade: ["persist", "remove"])]
    #[Groups(["pack:all"])]
    /** @var Collection<PackItem> $packItems*/
    #[ApiProperty(writableLink: true)]
    private Collection $packItems;

    #[ORM\Column(nullable: true)]
    #[Groups(['pack:all', 'review:all',  'offlineOrder:all', 'offlineOrderItem:all', 'order:all'])]
    private ?int $itemsQuantity = null;

    #[ORM\OneToMany(mappedBy: 'pack', targetEntity: OrderItem::class)]
    private Collection $orderItems;

    #[ORM\OneToMany(mappedBy: 'pack', targetEntity: OfflineOrderItem::class)]
    private Collection $offlineOrderItems;

    #[ORM\OneToMany(mappedBy: 'pack', targetEntity: PackPrice::class, cascade: ['persist', 'remove'])]
    #[Groups(["pack:all"])]
    private Collection $packPrice;

    #[ORM\OneToMany(mappedBy: 'pack', targetEntity: PackTranslate::class, cascade: ['persist', 'remove'])]
    #[Groups(["pack:all"])]
    #[ApiProperty(readableLink: true, writableLink: true)]
    private Collection $packTranslates;

    #[ORM\Column(nullable: true)]
    #[Groups(['pack:all'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['pack:all'])]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(length: 255)]
    #[Groups(['pack:all', 'review:all',  'offlineOrder:all', 'offlineOrderItem:all', 'order:all'])]
    private ?string $reference = null;

    #[ORM\ManyToMany(targetEntity: Promotion::class, mappedBy: 'pack')]
    private Collection $promotions;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
        $this->packItems = new ArrayCollection();
        $this->orderItems = new ArrayCollection();
        // $this->reviews = new ArrayCollection();
        $this->offlineOrderItems = new ArrayCollection();
        $this->packPrice = new ArrayCollection();
        $this->packTranslates = new ArrayCollection();
        $this->promotions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatus(): ?bool
    {
        return $this->status;
    }

    public function setStatus(?bool $status): self
    {
        $this->status = $status;

        return $this;
    }

    /**
     * @return Collection<int, PackItem>
     */
    public function getPackItems(): Collection
    {
        return $this->packItems;
    }

    public function addPackItem(PackItem $packItem): self
    {
        if (!$this->packItems->contains($packItem)) {
            $this->packItems->add($packItem);
            $packItem->setPack($this);
        }

        return $this;
    }

    public function removePackItem(PackItem $packItem): self
    {
        if ($this->packItems->removeElement($packItem)) {
            // set the owning side to null (unless already changed)
            if ($packItem->getPack() === $this) {
                $packItem->setPack(null);
            }
        }

        return $this;
    }

    public function getItemsQuantity(): ?int
    {
        return $this->itemsQuantity;
    }

    public function setItemsQuantity(?int $itemsQuantity): self
    {
        $this->itemsQuantity = $itemsQuantity;

        return $this;
    }


    /**
     * @return Collection<int, OrderItem>
     */
    public function getOrderItems(): Collection
    {
        return $this->orderItems;
    }

    public function addOrderItem(OrderItem $orderItem): self
    {
        if (!$this->orderItems->contains($orderItem)) {
            $this->orderItems->add($orderItem);
            $orderItem->setPack($this);
        }

        return $this;
    }

    public function removeOrderItem(OrderItem $orderItem): self
    {
        if ($this->orderItems->removeElement($orderItem)) {
            // set the owning side to null (unless already changed)
            if ($orderItem->getPack() === $this) {
                $orderItem->setPack(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OfflineOrderItem>
     */
    public function getOfflineOrderItems(): Collection
    {
        return $this->offlineOrderItems;
    }

    public function addOfflineOrderItem(OfflineOrderItem $offlineOrderItem): self
    {
        if (!$this->offlineOrderItems->contains($offlineOrderItem)) {
            $this->offlineOrderItems->add($offlineOrderItem);
            $offlineOrderItem->setPack($this);
        }

        return $this;
    }

    public function removeOfflineOrderItem(OfflineOrderItem $offlineOrderItem): self
    {
        if ($this->offlineOrderItems->removeElement($offlineOrderItem)) {
            // set the owning side to null (unless already changed)
            if ($offlineOrderItem->getPack() === $this) {
                $offlineOrderItem->setPack(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, PackPrice>
     */
    public function getPackPrice(): Collection
    {
        return $this->packPrice;
    }

    public function addPackPrice(PackPrice $packPrice): static
    {
        if (!$this->packPrice->contains($packPrice)) {
            $this->packPrice->add($packPrice);
            $packPrice->setPack($this);
        }

        return $this;
    }

    public function removePackPrice(PackPrice $packPrice): static
    {
        if ($this->packPrice->removeElement($packPrice)) {
            // set the owning side to null (unless already changed)
            if ($packPrice->getPack() === $this) {
                $packPrice->setPack(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, PackTranslate>
     */
    public function getPackTranslates(): Collection
    {
        return $this->packTranslates;
    }

    public function addPackTranslates(PackTranslate $packTranslate): self
    {
        if (!$this->packTranslates->contains($packTranslate)) {
            $this->packTranslates->add($packTranslate);
            $packTranslate->setPack($this);
        }

        return $this;
    }

    public function removePackTranslates(PackTranslate $packTranslate): self
    {
        if ($this->packTranslates->removeElement($packTranslate)) {
            // set the owning side to null (unless already changed)
            if ($packTranslate->getPack() === $this) {
                $packTranslate->setPack(null);
            }
        }

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = $reference;

        return $this;
    }

    /**
     * @return Collection<int, Promotion>
     */
    public function getPromotions(): Collection
    {
        return $this->promotions;
    }

    public function addPromotion(Promotion $promotion): static
    {
        if (!$this->promotions->contains($promotion)) {
            $this->promotions->add($promotion);
            $promotion->addPack($this);
        }

        return $this;
    }

    public function removePromotion(Promotion $promotion): static
    {
        if ($this->promotions->removeElement($promotion)) {
            $promotion->removePack($this);
        }

        return $this;
    }
}
