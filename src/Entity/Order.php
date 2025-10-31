<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiFilter;
use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Delete;
use App\Enum\OrderStatus;
use App\Enum\PaymentMethod;
use App\Enum\PaymentStatus;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use DateTimeImmutable;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['reference'], message: 'reference duplicated')]
#[ORM\Table(name: '`order`')]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    paginationClientItemsPerPage: true,
    normalizationContext: ['groups' => ['order:all']],
    denormalizationContext: ['groups' => ['order:write']],
    operations: [
        new GetCollection(
            security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_ORDERS')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Get(
            security: "is_granted('ACCESS_ROUTE', 'SHOW_ORDER')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Post(
            security: "is_granted('ACCESS_ROUTE', 'ADD_ORDER')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Put(
            security: "is_granted('ACCESS_ROUTE', 'UPDATE_ORDER')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Delete(
            security: "is_granted('ACCESS_ROUTE', 'DELETE_ORDER')",
            securityMessage: 'You are not authorized to access this resource.',
        )
    ]
)]
class Order
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["order:all", "order:write"])]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique: true, nullable: true)]
    #[Groups(["order:all", "order:write"])]
    private ?string $reference = null;

    #[ORM\ManyToOne(inversedBy: 'ordersBilling')]
    #[Groups(["order:all", 'order:write'])]
    private ?UserAddress $billingAddress = null;

    #[ORM\ManyToOne(inversedBy: 'ordersDelivery')]
    #[Groups(["order:all", "order:write"])]
    private ?UserAddress $deliveryAddress = null;

    #[ORM\Column()]
    #[Groups(["order:all", "order:write"])]
    private ?float $price = null;

    #[ORM\Column()]
    #[Groups(["order:all", "order:write"])]
    private ?int $itemsQuantity = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["order:all", "order:write"])]
    private ?string $comment = null;

    #[ORM\Column(length: 255, enumType: OrderStatus::class)]
    #[Groups(["order:all", "order:write"])]
    private ?OrderStatus $orderStatus = null;

    #[ORM\Column(length: 255, nullable: true, enumType: PaymentMethod::class)]
    #[Groups(["order:all", 'order:write'])]
    private ?PaymentMethod $paymentMethod = null;

    #[ORM\Column(length: 255, nullable: true, enumType: PaymentStatus::class)]
    #[Groups(["order:all", 'order:write'])]
    private ?PaymentStatus $paymentStatus = null;

    #[ORM\OneToMany(mappedBy: 'command', targetEntity: OrderItem::class, cascade: ['persist', 'remove'])]
    #[Groups(["order:all", "order:write"])]
    /** @var Collection<OrderItem> $orderItems*/
    #[ApiProperty(writableLink: true)]
    private Collection $orderItems;

    #[ORM\ManyToOne(inversedBy: 'orders')]
    #[Groups(["order:all", "order:write"])]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'orders')]
    #[Groups(["order:all", "order:write"])]
    private ?PromoCode $promoCode = null;

    #[ORM\Column]
    #[Groups(["order:all", "order:write"])]
    private ?bool $cgvAccepted = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["order:all", "order:write"])]
    private ?string $paymentIntentId = null;

    #[ORM\Column(nullable: true, options: ['default' => false])]
    #[Groups(["order:all", "order:write"])]
    private ?bool $isPaid = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["order:all", "order:write"])]
    private ?\DateTimeImmutable $paymentProcessedAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["order:all", "order:write"])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["order:all", "order:write"])]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["order:all", "order:write"])]
    private ?string $stripeSessionId = null;

    #[ORM\OneToOne(mappedBy: 'command', cascade: ['persist', 'remove'])]
    #[Groups(["order:all", "order:write"])]
    private ?Olivraison $olivraison = null;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
        $this->orderItems = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBillingAddress(): ?UserAddress
    {
        return $this->billingAddress;
    }

    public function setBillingAddress(?UserAddress $billingAddress): self
    {
        $this->billingAddress = $billingAddress;

        return $this;
    }

    public function getDeliveryAddress(): ?UserAddress
    {
        return $this->deliveryAddress;
    }

    public function setDeliveryAddress(?UserAddress $deliveryAddress): self
    {
        $this->deliveryAddress = $deliveryAddress;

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

    public function getItemsQuantity(): ?int
    {
        return $this->itemsQuantity;
    }

    public function setItemsQuantity(int $itemsQuantity): self
    {
        $this->itemsQuantity = $itemsQuantity;

        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): self
    {
        $this->comment = $comment;

        return $this;
    }

    public function getOrderStatus(): ?OrderStatus
    {
        return $this->orderStatus;
    }

    public function setOrderStatus(OrderStatus $orderStatus): self
    {
        $this->orderStatus = $orderStatus;

        return $this;
    }

    public function getPaymentMethod(): ?PaymentMethod
    {
        return $this->paymentMethod;
    }

    public function setPaymentMethod(PaymentMethod $paymentMethod): self
    {
        $this->paymentMethod = $paymentMethod;

        return $this;
    }

    public function getPaymentStatus(): ?PaymentStatus
    {
        return $this->paymentStatus;
    }

    public function setPaymentStatus(PaymentStatus $paymentStatus): self
    {
        $this->paymentStatus = $paymentStatus;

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
            $orderItem->setCommand($this);
        }

        return $this;
    }

    public function removeOrderItem(OrderItem $orderItem): self
    {
        if ($this->orderItems->removeElement($orderItem)) {
            // set the owning side to null (unless already changed)
            if ($orderItem->getCommand() === $this) {
                $orderItem->setCommand(null);
            }
        }

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;

        return $this;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(?string $reference): self
    {
        $this->reference = $reference;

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


    #[ORM\PrePersist]
    public function setUpdatedAtDefaultValue(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getPromoCode(): ?PromoCode
    {
        return $this->promoCode;
    }

    public function setPromoCode(?PromoCode $promoCode): static
    {
        $this->promoCode = $promoCode;

        return $this;
    }

    public function isCgvAccepted(): ?bool
    {
        return $this->cgvAccepted;
    }

    public function setCgvAccepted(bool $cgvAccepted): static
    {
        $this->cgvAccepted = $cgvAccepted;

        return $this;
    }

    public function getPaymentIntentId(): ?string
    {
        return $this->paymentIntentId;
    }

    public function setPaymentIntentId(string $paymentIntentId): static
    {
        $this->paymentIntentId = $paymentIntentId;
        return $this;
    }

    public function isPaid(): ?bool
    {
        return $this->isPaid;
    }

    public function setPaid(?bool $isPaid): static
    {
        $this->isPaid = $isPaid;

        return $this;
    }

    public function getPaymentProcessedAt(): ?\DateTimeImmutable
    {
        return $this->paymentProcessedAt;
    }

    public function setPaymentProcessedAt(?\DateTimeImmutable $paymentProcessedAt): static
    {
        $this->paymentProcessedAt = $paymentProcessedAt;

        return $this;
    }

    public function getStripeSessionId(): ?string
    {
        return $this->stripeSessionId;
    }

    public function setStripeSessionId(?string $stripeSessionId): static
    {
        $this->stripeSessionId = $stripeSessionId;

        return $this;
    }

    public function getOlivraison(): ?Olivraison
    {
        return $this->olivraison;
    }

    public function setOlivraison(?Olivraison $olivraison): static
    {
        // unset the owning side of the relation if necessary
        if ($olivraison === null && $this->olivraison !== null) {
            $this->olivraison->setCommand(null);
        }

        // set the owning side of the relation if necessary
        if ($olivraison !== null && $olivraison->getCommand() !== $this) {
            $olivraison->setCommand($this);
        }

        $this->olivraison = $olivraison;

        return $this;
    }
}
