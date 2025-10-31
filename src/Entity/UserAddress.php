<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiFilter;
use App\Repository\UserAddressRepository;
use App\Enum\AddressType;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Delete;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: UserAddressRepository::class)]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_USER_ADDRESSES')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Get(
            security: "is_granted('ACCESS_ROUTE', 'SHOW_USER_ADDRESS')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Post(
            security: "is_granted('ACCESS_ROUTE', 'ADD_USER_ADDRESS')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Put(
            security: "is_granted('ACCESS_ROUTE', 'UPDATE_USER_ADDRESS')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Delete(
            security: "is_granted('ACCESS_ROUTE', 'DELETE_USER_ADDRESS')",
            securityMessage: 'You are not authorized to access this resource.',
        )
    ]
)]
class UserAddress
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["order:all", "order:write", "user:all"])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(["order:all", "order:write", "user:all"])]
    private ?string $firstName = null;

    #[ORM\Column(length: 255)]
    #[Groups(["order:all", "order:write", "user:all"])]
    private ?string $lastName = null;

    #[ORM\Column(length: 255)]
    #[Groups(["order:all", "order:write", "user:all"])]
    private ?string $email = null;

    #[ORM\Column(length: 255)]
    #[Groups(["order:all", "order:write", "user:all"])]
    private ?string $telephone = null;

    #[ORM\Column(length: 255)]
    #[Groups(["order:all", "order:write", "user:all"])]
    private ?string $ville = null;

    #[ORM\Column(length: 10)]
    #[Groups(["order:all", "order:write", "user:all"])]
    private ?string $zipCode = null;

    #[ORM\Column(length: 255)]
    #[Groups(["order:all", "order:write", "user:all"])]
    private ?string $address = null;

    #[ORM\Column(length: 50, enumType: AddressType::class)]
    #[Groups(["order:all", "order:write", "user:all"])]
    private ?AddressType $addressType = null;

    #[ORM\ManyToOne(inversedBy: 'UserAddress')]
    // #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\OneToMany(mappedBy: 'billingAddress', targetEntity: Order::class)]
    private Collection $ordersBilling;

    #[ORM\OneToMany(mappedBy: 'deliveryAddress', targetEntity: Order::class)]
    private Collection $ordersDelivery;

    public function __construct()
    {
        $this->ordersBilling = new ArrayCollection();
        $this->ordersDelivery = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    #[Groups(["order:all", "order:write", "user:all"])]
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

    public function setTelephone(?string $telephone): self
    {
        $this->telephone = $telephone;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(?string $ville): self
    {
        $this->ville = $ville;

        return $this;
    }

    public function getZipCode(): ?string
    {
        return $this->zipCode;
    }

    public function setZipCode(?string $zipCode): self
    {
        $this->zipCode = $zipCode;

        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): self
    {
        $this->address = $address;

        return $this;
    }

    public function getAddressType(): ?AddressType
    {
        return $this->addressType;
    }

    public function setAddressType(?AddressType $addressType): self
    {
        $this->addressType = $addressType;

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

    /**
     * @return Collection<int, Order>
     */
    public function getOrdersBilling(): Collection
    {
        return $this->ordersBilling;
    }

    public function addOrdersBilling(Order $ordersBilling): self
    {
        if (!$this->ordersBilling->contains($ordersBilling)) {
            $this->ordersBilling->add($ordersBilling);
            $ordersBilling->setBillingAddress($this);
        }

        return $this;
    }

    public function removeOrdersBilling(Order $ordersBilling): self
    {
        if ($this->ordersBilling->removeElement($ordersBilling)) {
            if ($ordersBilling->getBillingAddress() === $this) {
                $ordersBilling->setBillingAddress(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Order>
     */
    public function getOrdersDelivery(): Collection
    {
        return $this->ordersDelivery;
    }

    public function addOrdersDelivery(Order $ordersDelivery): self
    {
        if (!$this->ordersDelivery->contains($ordersDelivery)) {
            $this->ordersDelivery->add($ordersDelivery);
            $ordersDelivery->setDeliveryAddress($this);
        }

        return $this;
    }

    public function removeOrdersDelivery(Order $ordersDelivery): self
    {
        if ($this->ordersDelivery->removeElement($ordersDelivery)) {
            if ($ordersDelivery->getDeliveryAddress() === $this) {
                $ordersDelivery->setDeliveryAddress(null);
            }
        }

        return $this;
    }
}
