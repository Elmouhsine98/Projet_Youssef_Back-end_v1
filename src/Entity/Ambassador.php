<?php

namespace App\Entity;

use App\Repository\AmbassadorRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Delete;
use App\Enum\AmbassadorType;
use App\Enum\PartnerType;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use Doctrine\DBAL\Types\Types;
use Symfony\Component\Serializer\Annotation\Groups;

// #[ORM\Entity(repositoryClass: AmbassadorRepository::class)]
#[ORM\Entity]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    paginationClientItemsPerPage: true,
    normalizationContext: ['groups' => ['abmassador:all']],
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
class Ambassador extends PartnerRequest
{
    #[ORM\Column(length: 255, enumType: AmbassadorType::class)]
    #[Groups(["partnerRequest:all", "abmassador:all", "partnerRequest:write"])]
    private ?AmbassadorType $ambassadorType = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    #[Groups(["partnerRequest:all", "abmassador:all", "partnerRequest:write"])]
    private ?\DateTimeInterface $birthday = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["partnerRequest:all", "abmassador:all", "partnerRequest:write"])]
    private ?string $birthplace = null;

    #[ORM\Column(length: 255)]
    #[Groups(["partnerRequest:all", "abmassador:all", "partnerRequest:write"])]
    private ?string $fonction = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["partnerRequest:all", "abmassador:all", "partnerRequest:write"])]
    private ?string $otherType = null;

    #[ORM\OneToMany(mappedBy: 'ambassador', targetEntity: PromoCode::class)]
    #[Groups(["partnerRequest:all", "abmassador:all", "partnerRequest:write"])]
    private Collection $promoCodes;

    public function __construct()
    {
        parent::__construct();
        $this->promoCodes = new ArrayCollection();
    }

    public function getAmbassadorType(): ?AmbassadorType
    {
        return $this->ambassadorType;
    }

    public function setAmbassadorType(AmbassadorType $ambassadorType): static
    {
        $this->ambassadorType = $ambassadorType;
        return $this;
    }

    public function getBirthday(): ?\DateTimeInterface
    {
        return $this->birthday;
    }

    public function setBirthday(?\DateTimeInterface $birthday): static
    {
        $this->birthday = $birthday;

        return $this;
    }

    public function getBirthplace(): ?string
    {
        return $this->birthplace;
    }

    public function setBirthplace(?string $birthplace): static
    {
        $this->birthplace = $birthplace;

        return $this;
    }

    public function getFonction(): ?string
    {
        return $this->fonction;
    }

    public function setFonction(string $fonction): static
    {
        $this->fonction = $fonction;
        return $this;
    }

    public function getOtherType(): ?string
    {
        return $this->otherType;
    }

    public function setOtherType(?string $otherType): static
    {
        $this->otherType = $otherType;

        return $this;
    }

    /**
     * @return Collection<int, PromoCode>
     */
    public function getPromoCodes(): Collection
    {
        return $this->promoCodes;
    }

    public function addPromoCode(PromoCode $promoCode): static
    {
        if (!$this->promoCodes->contains($promoCode)) {
            $this->promoCodes->add($promoCode);
            $promoCode->setAmbassador($this);
        }

        return $this;
    }

    public function removePromoCode(PromoCode $promoCode): static
    {
        if ($this->promoCodes->removeElement($promoCode)) {
            // set the owning side to null (unless already changed)
            if ($promoCode->getAmbassador() === $this) {
                $promoCode->setAmbassador(null);
            }
        }

        return $this;
    }
}
