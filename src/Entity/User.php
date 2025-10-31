<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\Delete;
use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use App\State\MeProvider;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Controller\UserController;
use App\Enum\UserStatus;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use DateTimeImmutable;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Serializer\Annotation\Groups;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[Vich\Uploadable]
#[UniqueEntity(fields: ['email', 'username'], message: 'field duplicated')]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    paginationClientItemsPerPage: true,
    normalizationContext: ['groups' => ['user:all']],
    order: ["roles" => "ASC"],
    operations: [
        new GetCollection(
            security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_USERS')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Get(
            security: "is_granted('ACCESS_ROUTE', 'SHOW_USER')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Post(
            deserialize: false,
            controller: UserController::class,
            // security: "is_granted('ACCESS_ROUTE', 'ADD_USER')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Post(
            deserialize: false,
            controller: UserController::class . '::forgottenPassword',
            uriTemplate: "/users/password/forgot",
            // security: "is_granted('ACCESS_ROUTE', 'ADD_PROMO_CODE')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Put(
            deserialize: false,
            controller: UserController::class . '::__invokePUT',
            security: "is_granted('ACCESS_ROUTE', 'UPDATE_USER')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Post(
            deserialize: false,
            controller: UserController::class . '::editPassword',
            uriTemplate: "/users/password/edit",
            security: "is_granted('ACCESS_ROUTE', 'UPDATE_PASSWORD')",
            securityMessage: 'You are not authorized to access this resource.',
            priority: 1, // Ensure this route is matched before the generic PUT operation
        ),
        new Delete(
            security: "is_granted('ACCESS_ROUTE', 'DELETE_USER')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Get(
            uriTemplate: "/me",
            provider: MeProvider::class
        )
    ]
)]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["review:all", "order:all", "user:all"])]
    private ?int $id = null;

    #[ORM\Column(length: 255, unique: true, nullable: true)]
    #[Groups(["review:all", "order:all", "user:all"])]
    private ?string $email = null;

    #[ORM\Column(length: 255, unique: true, nullable: true)]
    #[Groups(["review:all", "order:all", "user:all"])]
    private ?string $username = null;

    #[ORM\Column]
    #[Groups(["review:all", "order:all", "user:all"])]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column(nullable: true)]
    private ?string $password = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["review:all", "order:all", "user:all"])]
    private ?string $firstName = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["review:all", "order:all", "user:all"])]
    private ?string $lastName = null;

    // #[ORM\Column(length: 255, nullable: true)]
    // #[Groups(["review:all", "order:all"])]
    // private ?string $telephone = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["review:all", "order:all", "user:all"])]
    private ?string $loginWith = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["review:all", "order:all", "user:all"])]
    private ?string $photo = null;

    #[Vich\UploadableField(mapping: "user_images", fileNameProperty: "photo")]
    private ?File $file = null;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: Reviews::class, cascade: ['remove'])]
    private Collection $reviews;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: UserAddress::class, cascade: ['remove'])]
    #[Groups(["review:all", "order:all", "user:all"])]
    private Collection $UserAddress;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: Order::class, cascade: ['remove'])]
    private Collection $orders;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $resetToken = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["review:all", "order:all", "user:all"])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\ManyToOne(inversedBy: 'users')]
    #[Groups(["user:all"])]
    private ?Role $role = null;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: UserPromoCode::class)]
    private Collection $userPromoCodes;

    #[ORM\ManyToOne(inversedBy: 'users')]
    #[Groups(["user:all"])]
    private ?Country $country = null;

    #[ORM\Column]
    #[Groups(["user:all"])]
    private ?bool $newsletter = null;

    #[ORM\Column]
    #[Groups(["user:all", "order:all"])]
    private ?int $welcomeDiscount = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["user:all", "order:all"])]
    private ?\DateTimeImmutable $birthday = null;

    #[ORM\Column(nullable: true, enumType: UserStatus::class)]
    #[Groups(["user:all", "order:all"])]
    private UserStatus $status;


    public function __construct()
    {
        $this->welcomeDiscount = 10;
        $this->status = UserStatus::APPROVED;
        $this->createdAt = new DateTimeImmutable();
        $this->reviews = new ArrayCollection();
        $this->UserAddress = new ArrayCollection();
        $this->orders = new ArrayCollection();
        $this->userPromoCodes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    public function setRoles(array $roles): self
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials()
    {
        // If you store any temporary, sensitive data on the user, clear it here
        // $this->plainPassword = null;
    }

    /**
     * @return Collection<int, Reviews>
     */
    public function getReviews(): Collection
    {
        return $this->reviews;
    }

    public function addReview(Reviews $review): self
    {
        if (!$this->reviews->contains($review)) {
            $this->reviews->add($review);
            $review->setUser($this);
        }

        return $this;
    }

    public function removeReview(Reviews $review): self
    {
        if ($this->reviews->removeElement($review)) {
            // set the owning side to null (unless already changed)
            if ($review->getUser() === $this) {
                $review->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, UserAddress>
     */
    public function getUserAddress(): Collection
    {
        return $this->UserAddress;
    }

    public function addUserAdress(UserAddress $userAdress): self
    {
        if (!$this->UserAddress->contains($userAdress)) {
            $this->UserAddress->add($userAdress);
            $userAdress->setUser($this);
        }

        return $this;
    }

    public function removeUserAdress(UserAddress $userAdress): self
    {
        if ($this->UserAddress->removeElement($userAdress)) {
            // set the owning side to null (unless already changed)
            if ($userAdress->getUser() === $this) {
                $userAdress->setUser(null);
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

    public function addOrder(Order $order): self
    {
        if (!$this->orders->contains($order)) {
            $this->orders->add($order);
            $order->setUser($this);
        }

        return $this;
    }

    public function removeOrder(Order $order): self
    {
        if ($this->orders->removeElement($order)) {
            // set the owning side to null (unless already changed)
            if ($order->getUser() === $this) {
                $order->setUser(null);
            }
        }

        return $this;
    }

    public function getResetToken(): ?string
    {
        return $this->resetToken;
    }

    public function setResetToken(?string $resetToken): self
    {
        $this->resetToken = $resetToken;

        return $this;
    }

    public function getLoginWith(): ?string
    {
        return $this->loginWith;
    }

    public function setLoginWith(?string $loginWith): self
    {
        $this->loginWith = $loginWith;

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

    #[Groups(["review:all", "order:all", "user:all"])]
    public function getFullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }

    public function getPhoto(): ?string
    {
        return  $this->photo ? "/uploads/user_images/" . $this->photo : $this->photo;
    }

    public function setPhoto(?string $photo): self
    {
        $this->photo = $photo;

        return $this;
    }


    public function getFile(): ?File
    {
        return $this->file;
    }

    public function setFile(?File $file = null): void
    {
        $this->file = $file;
    }

    // public function getTelephone(): ?string
    // {
    //     return $this->telephone;
    // }

    // public function setTelephone(?string $telephone): self
    // {
    //     $this->telephone = $telephone;

    //     return $this;
    // }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(?string $username): static
    {
        $this->username = $username;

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

    public function getRole(): ?Role
    {
        return $this->role;
    }

    public function setRole(?Role $role): static
    {
        $this->role = $role;

        return $this;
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
            $userPromoCode->setUser($this);
        }

        return $this;
    }

    public function removeUserPromoCode(UserPromoCode $userPromoCode): static
    {
        if ($this->userPromoCodes->removeElement($userPromoCode)) {
            // set the owning side to null (unless already changed)
            if ($userPromoCode->getUser() === $this) {
                $userPromoCode->setUser(null);
            }
        }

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

    public function isNewsletter(): ?bool
    {
        return $this->newsletter;
    }

    public function setNewsletter(bool $newsletter): static
    {
        $this->newsletter = $newsletter;

        return $this;
    }

    public function getWelcomeDiscount(): ?int
    {
        return $this->welcomeDiscount;
    }

    public function setWelcomeDiscount(int $welcomeDiscount): static
    {
        $this->welcomeDiscount = $welcomeDiscount;

        return $this;
    }

    public function getBirthday(): ?\DateTimeImmutable
    {
        return $this->birthday;
    }

    public function setBirthday(?\DateTimeImmutable $birthday): static
    {
        $this->birthday = $birthday;

        return $this;
    }

    public function getStatus(): ?UserStatus
    {
        return $this->status;
    }

    public function setStatus(?UserStatus $status): static
    {
        $this->status = $status;

        return $this;
    }
}
