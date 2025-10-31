<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use App\Repository\PromoCodeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use App\Controller\PromoCodeController;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use DateTimeImmutable;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: PromoCodeRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['name'], message: 'code promo duplicated')]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    normalizationContext: ['groups' => ["promoCode:all"]],
    operations: [
        new GetCollection(
            security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_PROMO_CODES')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Get(
            security: "is_granted('ACCESS_ROUTE', 'SHOW_PROMO_CODE')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Post(
            security: "is_granted('ACCESS_ROUTE', 'ADD_PROMO_CODE')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Post(
            deserialize: false,
            controller: PromoCodeController::class . '::usePromoCode',
            uriTemplate: "/promo_codes/use",
            // security: "is_granted('ACCESS_ROUTE', 'ADD_PROMO_CODE')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Put(
            security: "is_granted('ACCESS_ROUTE', 'UPDATE_PROMO_CODE')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Delete(
            security: "is_granted('ACCESS_ROUTE', 'DELETE_PROMO_CODE')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        // new Delete(
        //     deserialize: false,
        //     controller: PromoCodeController::class . '::removePromoCode',
        //     uriTemplate: "/promo_codes/unuse",
        //     // security: "is_granted('ACCESS_ROUTE', 'ADD_PROMO_CODE')",
        //     // securityMessage: 'You are not authorized to access this resource.',
        // )
    ]
)]

class PromoCode
{
    public const STATUS_ACTIVE = 1;
    public const STATUS_INACTIVE = 0;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["promoCode:all", "order:all", "offlineOrder:all", "partnerRequest:all", "abmassador:all"])]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique: true, nullable: true)]
    #[Groups(["promoCode:all", "order:all", "offlineOrder:all", "partnerRequest:all", "abmassador:all"])]
    private ?string $name = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["promoCode:all", "order:all", "offlineOrder:all", "partnerRequest:all", "abmassador:all"])]
    private ?int $discount = null;

    #[ORM\Column()]
    #[Groups(["promoCode:all", "order:all", "offlineOrder:all"])]
    private int $status = self::STATUS_ACTIVE;

    #[ORM\ManyToOne(inversedBy: 'promoCodes')]
    #[Groups(["promoCode:all", "order:all", "offlineOrder:all"])]
    private ?Country $country = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    #[Groups(["promoCode:all", "order:all", "offlineOrder:all"])]
    private ?\DateTimeInterface $startAt = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    #[Groups(["promoCode:all", "order:all", "offlineOrder:all"])]
    private ?\DateTimeInterface $endAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["promoCode:all", "order:all", "offlineOrder:all"])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(mappedBy: 'promoCode', targetEntity: UserPromoCode::class)]
    private Collection $userPromoCodes;

    #[ORM\OneToMany(mappedBy: 'promoCode', targetEntity: Order::class)]
    private Collection $orders;

    #[ORM\OneToMany(mappedBy: 'promoCode', targetEntity: OfflineOrder::class)]
    private Collection $offlineOrders;

    #[ORM\ManyToOne(inversedBy: 'promoCodes')]
    #[Groups(["promoCode:all"])]
    private ?Ambassador $ambassador = null;


    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->userPromoCodes = new ArrayCollection();
        $this->orders = new ArrayCollection();
        $this->offlineOrders = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getDiscount(): ?int
    {
        return $this->discount;
    }

    public function setDiscount(?int $discount): self
    {
        $this->discount = $discount;

        return $this;
    }

    public function getStartAt(): ?\DateTimeInterface
    {
        return $this->startAt;
    }

    public function setStartAt(?\DateTimeInterface $startAt): self
    {
        $this->startAt = $startAt;

        return $this;
    }

    public function getEndAt(): ?\DateTimeInterface
    {
        return $this->endAt;
    }

    public function setEndAt(?\DateTimeInterface $endAt): self
    {
        $this->endAt = $endAt;

        return $this;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function setStatus(int $status): self
    {
        $this->status = $status;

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
    public function setCreatedAtValue(): void
    {
        $this->createdAt = new DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new DateTimeImmutable();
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

    // src/Entity/PromoCode.php
    public function isValid(): bool
    {
        $now = new \DateTimeImmutable();

        return
            $this->status === self::STATUS_ACTIVE &&
            $this->startAt <= $now &&
            $this->endAt >= $now;
    }

    /**
     * @return Collection<int, UserPromoCode>
     */
    public function getUserPromoCodes(): Collection
    {
        return $this->userPromoCodes;
    }

    public function addUserPromoCode(UserPromoCode $userPromoCode): static
    {
        if (!$this->userPromoCodes->contains($userPromoCode)) {
            $this->userPromoCodes->add($userPromoCode);
            $userPromoCode->setPromoCode($this);
        }

        return $this;
    }

    public function removeUserPromoCode(UserPromoCode $userPromoCode): static
    {
        if ($this->userPromoCodes->removeElement($userPromoCode)) {
            // set the owning side to null (unless already changed)
            if ($userPromoCode->getPromoCode() === $this) {
                $userPromoCode->setPromoCode(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Order>
     */
    public function getOrders(): Collection
    {
        return $this->orders;
    }

    public function addOrder(Order $order): static
    {
        if (!$this->orders->contains($order)) {
            $this->orders->add($order);
            $order->setPromoCode($this);
        }

        return $this;
    }

    public function removeOrder(Order $order): static
    {
        if ($this->orders->removeElement($order)) {
            // set the owning side to null (unless already changed)
            if ($order->getPromoCode() === $this) {
                $order->setPromoCode(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OfflineOrder>
     */
    public function getOfflineOrders(): Collection
    {
        return $this->offlineOrders;
    }

    public function addOfflineOrder(OfflineOrder $offlineOrder): static
    {
        if (!$this->offlineOrders->contains($offlineOrder)) {
            $this->offlineOrders->add($offlineOrder);
            $offlineOrder->setPromoCode($this);
        }

        return $this;
    }

    public function removeOfflineOrder(OfflineOrder $offlineOrder): static
    {
        if ($this->offlineOrders->removeElement($offlineOrder)) {
            // set the owning side to null (unless already changed)
            if ($offlineOrder->getPromoCode() === $this) {
                $offlineOrder->setPromoCode(null);
            }
        }

        return $this;
    }

    public function getAmbassador(): ?Ambassador
    {
        return $this->ambassador;
    }

    public function setAmbassador(?Ambassador $ambassador): static
    {
        $this->ambassador = $ambassador;

        return $this;
    }
}
