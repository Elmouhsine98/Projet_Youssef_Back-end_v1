<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use App\Repository\PartnerRequestRepository;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Delete;
use App\Enum\PartnerType;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use App\Helpers\Helpers;
use Doctrine\DBAL\Types\Types;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: PartnerRequestRepository::class)]
#[ORM\InheritanceType('SINGLE_TABLE')]
#[ORM\DiscriminatorColumn(name: 'partner_type', type: 'string')]
#[ORM\DiscriminatorMap([
    'AMBASSADOR' => Ambassador::class,
    'BULK' => Bulk::class,
    'WHOLESALE' => Wholesale::class,
])]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    paginationClientItemsPerPage: true,
    normalizationContext: ['groups' => ['partnerRequest:all']],
    denormalizationContext: ['groups' => ['partnerRequest:write']],
    operations: [
        new GetCollection(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_REVIEWS')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Get(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_REVIEW')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Post(
            // security: "is_granted('ACCESS_ROUTE', 'ADD_REVIEW')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Put(
            // security: "is_granted('ACCESS_ROUTE', 'UPDATE_REVIEW')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Delete(
            // security: "is_granted('ACCESS_ROUTE', 'DELETE_REVIEW')",
            // securityMessage: 'You are not authorized to access this resource.',
        )
    ]
)]
class PartnerRequest
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["partnerRequest:all", "quotation:all", "promoCode:all"])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(["partnerRequest:all", "quotation:all", "promoCode:all", "partnerRequest:write"])]
    private ?string $firstName = null;

    #[ORM\Column(length: 255)]
    #[Groups(["partnerRequest:all", "quotation:all", "promoCode:all", "partnerRequest:write"])]
    private ?string $lastName = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["partnerRequest:all", "quotation:all", "promoCode:all", "partnerRequest:write"])]
    private ?string $nickName = null;

    #[ORM\Column(length: 255)]
    #[Groups(["partnerRequest:all", "quotation:all", "promoCode:all", "partnerRequest:write"])]
    private ?string $email = null;

    #[ORM\Column(length: 255)]
    #[Groups(["partnerRequest:all", "quotation:all", "promoCode:all", "partnerRequest:write"])]
    private ?string $telephone = null;

    #[ORM\Column(length: 255)]
    #[Groups(["partnerRequest:all", "quotation:all", "promoCode:all", "partnerRequest:write"])]
    private ?string $address = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["partnerRequest:all", "quotation:all", "partnerRequest:write"])]
    private ?string $message = null;

    #[ORM\Column(length: 255)]
    #[Groups(["partnerRequest:all", "quotation:all", "partnerRequest:write"])]
    private ?string $type = null;

    #[ORM\OneToMany(mappedBy: 'partnerRequest', targetEntity: PartnerSocialMedia::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups(["partnerRequest:all", "partnerRequest:write"])]
    private Collection $partnerSocialMedia;

    #[ORM\Column]
    #[Groups(["partnerRequest:all", "partnerRequest:write"])]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();

        switch (Helpers::getClassName($this->getPartnerRequestType())) {
            case 'AMBASSADOR':
                $this->type = 'AMBASSADOR';
                break;
            case 'BULK':
                $this->type = 'BULK';
                break;
            case 'WHOLESALE':
                $this->type = 'WHOLESALE';
                break;
        }
        $this->partnerSocialMedia = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    #[Groups(["partnerRequest:all", "quotation:all", "abmassador:all", "quotation:all", "wholesale:all", "quotation:all", "bulk:all", "quotation:all"])]
    public function getPartnerRequestType(): string
    {
        return (new \ReflectionClass($this))->getShortName();
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;
        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;
        return $this;
    }

    public function getNickName(): ?string
    {
        return $this->nickName;
    }

    public function setNickName(?string $nickName): static
    {
        $this->nickName = $nickName;
        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;
        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(string $telephone): static
    {
        $this->telephone = $telephone;
        return $this;
    }

    // public function getType(): ?PartnerType
    // {
    //     return $this->type;
    // }

    // public function setType(PartnerType $type): static
    // {
    //     $this->type = $type;
    //     return $this;
    // }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(string $address): static
    {
        $this->address = $address;
        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(?string $message): static
    {
        $this->message = $message;
        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    /**
     * @return Collection<int, PartnerSocialMedia>
     */
    public function getPartnerSocialMedia(): Collection
    {
        return $this->partnerSocialMedia;
    }

    public function addPartnerSocialMedium(PartnerSocialMedia $partnerSocialMedium): static
    {
        if (!$this->partnerSocialMedia->contains($partnerSocialMedium)) {
            $this->partnerSocialMedia->add($partnerSocialMedium);
            $partnerSocialMedium->setPartnerRequest($this);
        }

        return $this;
    }

    public function removePartnerSocialMedium(PartnerSocialMedia $partnerSocialMedium): static
    {
        if ($this->partnerSocialMedia->removeElement($partnerSocialMedium)) {
            // set the owning side to null (unless already changed)
            if ($partnerSocialMedium->getPartnerRequest() === $this) {
                $partnerSocialMedium->setPartnerRequest(null);
            }
        }

        return $this;
    }
}
