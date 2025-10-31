<?php

namespace App\Entity;

use App\Repository\OfflineOrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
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
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: OfflineOrderRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['reference'], message: 'reference duplicated')]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    paginationClientItemsPerPage: true,
    normalizationContext: ['groups' => ['offlineOrder:all']],
    denormalizationContext: ['groups' => ['offlineorder:write']],
    operations: [
        new GetCollection(
            security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_OFFLINE_ORDERS')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Get(
            security: "is_granted('ACCESS_ROUTE', 'SHOW_OFFLINE_ORDER')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Post(
            // security: "is_granted('ACCESS_ROUTE', 'ADD_OFFLINE_ORDER')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Put(
            security: "is_granted('ACCESS_ROUTE', 'UPDATE_OFFLINE_ORDER')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Delete(
            security: "is_granted('ACCESS_ROUTE', 'DELETE_OFFLINE_ORDER')",
            securityMessage: 'You are not authorized to access this resource.',
        )
    ]
)]

class OfflineOrder
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?string $uid = null;

    #[ORM\Column]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?string $reference = null;

    #[ORM\Column(length: 255)]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?string $firstName = null;

    #[ORM\Column(length: 255)]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?string $lastName = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?string $email = null;

    #[ORM\Column(length: 255)]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?string $telephone = null;

    #[ORM\Column(length: 255)]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?string $address = null;

    #[ORM\Column(length: 255)]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?string $ville = null;

    #[ORM\Column]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?int $zipCode = null;

    #[ORM\Column()]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?float $price = null;

    #[ORM\Column]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?int $itemsQuantity = null;

    #[ORM\Column]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?bool $cgvAccepted = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?string $comment = null;

    #[ORM\Column(length: 255, enumType: OrderStatus::class)]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?OrderStatus $orderStatus = null;

    #[ORM\Column(length: 255, nullable: true, enumType: PaymentMethod::class)]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?PaymentMethod $paymentMethod = null;

    #[ORM\Column(length: 255, nullable: true, enumType: PaymentStatus::class)]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?PaymentStatus $paymentStatus = null;

    #[ORM\OneToMany(mappedBy: 'offlineOrder', targetEntity: OfflineOrderItem::class, cascade: ['persist', 'remove'])]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    /** @var Collection<OfflineOrderItem> $offlineOrderItems*/
    #[ApiProperty(writableLink: true)]
    private Collection $offlineOrderItems;

    #[ORM\ManyToOne(inversedBy: 'offlineOrders')]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?PromoCode $promoCode = null;

    #[ORM\Column()]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToOne(mappedBy: 'offlineOrder', cascade: ['persist', 'remove'])]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?OfflineOlivraison $offlineOlivraison = null;

    public function __construct()
    {
        $this->offlineOrderItems = new ArrayCollection();
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(string $reference): self
    {
        $this->reference = $reference;

        return $this;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(?string $firstName): self
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(?string $lastName): self
    {
        $this->lastName = $lastName;

        return $this;
    }

    #[Groups(["offlineOrder:all"])]
    public function getFullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(string $telephone): self
    {
        $this->telephone = $telephone;

        return $this;
    }
    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(string $address): self
    {
        $this->address = $address;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(string $ville): self
    {
        $this->ville = $ville;

        return $this;
    }

    public function getZipCode(): ?int
    {
        return $this->zipCode;
    }

    public function setZipCode(int $zipCode): self
    {
        $this->zipCode = $zipCode;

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
            $offlineOrderItem->setOfflineOrder($this);
        }

        return $this;
    }

    public function removeOfflineOrderItem(OfflineOrderItem $offlineOrderItem): self
    {
        if ($this->offlineOrderItems->removeElement($offlineOrderItem)) {
            // set the owning side to null (unless already changed)
            if ($offlineOrderItem->getOfflineOrder() === $this) {
                $offlineOrderItem->setOfflineOrder(null);
            }
        }

        return $this;
    }

    public function getUid(): ?string
    {
        return $this->uid;
    }

    public function setUid(string $uid): self
    {
        $this->uid = $uid;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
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

    public function getOfflineOlivraison(): ?OfflineOlivraison
    {
        return $this->offlineOlivraison;
    }

    public function setOfflineOlivraison(?OfflineOlivraison $offlineOlivraison): static
    {
        // unset the owning side of the relation if necessary
        if ($offlineOlivraison === null && $this->offlineOlivraison !== null) {
            $this->offlineOlivraison->setOfflineOrder(null);
        }

        // set the owning side of the relation if necessary
        if ($offlineOlivraison !== null && $offlineOlivraison->getOfflineOrder() !== $this) {
            $offlineOlivraison->setOfflineOrder($this);
        }

        $this->offlineOlivraison = $offlineOlivraison;

        return $this;
    }
}
