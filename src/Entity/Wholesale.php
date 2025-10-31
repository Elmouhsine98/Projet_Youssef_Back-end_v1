<?php

namespace App\Entity;

use App\Repository\WholesaleRepository;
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
use App\Enum\PartnerType;
use App\Enum\ResponsabiliteType;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use Doctrine\DBAL\Types\Types;
use Symfony\Component\Serializer\Annotation\Groups;

// #[ORM\Entity(repositoryClass: WholesaleRepository::class)]
#[ORM\Entity]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    paginationClientItemsPerPage: true,
    normalizationContext: ['groups' => ['wholesale:all']],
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
class Wholesale extends PartnerRequest
{
    #[ORM\Column(length: 255)]
    #[Groups(["partnerRequest:all", "wholesale:all", "partnerRequest:write", "quotation:all"])]
    private ?string $societe = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["partnerRequest:all", "wholesale:all", "partnerRequest:write", "quotation:all"])]
    private ?string $reference = null;

    #[ORM\Column(length: 255, enumType: ResponsabiliteType::class)]
    #[Groups(["partnerRequest:all", "wholesale:all", "partnerRequest:write", "quotation:all"])]
    private ?ResponsabiliteType $responsabilite = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["partnerRequest:all", "wholesale:all", "partnerRequest:write", "quotation:all"])]
    private ?string $responsabiliteCustom = null;

    #[ORM\Column(length: 255)]
    #[Groups(["partnerRequest:all", "wholesale:all", "partnerRequest:write", "quotation:all"])]
    private ?string $sirenne = null;

    #[ORM\OneToMany(mappedBy: 'wholesale', targetEntity: Quotation::class)]
    private Collection $quotations;

    public function __construct()
    {
        parent::__construct();
        $this->quotations = new ArrayCollection();
    }

    public function getSociete(): ?string
    {
        return $this->societe;
    }

    public function setSociete(string $societe): static
    {
        $this->societe = $societe;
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

    public function getResponsabilite(): ?ResponsabiliteType
    {
        return $this->responsabilite;
    }

    public function setResponsabilite(ResponsabiliteType $responsabilite): static
    {
        $this->responsabilite = $responsabilite;
        return $this;
    }

    public function getResponsabiliteCustom(): ?string
    {
        return $this->responsabiliteCustom;
    }
    public function setResponsabiliteCustom(?string $responsabiliteCustom): static
    {
        $this->responsabiliteCustom = $responsabiliteCustom;
        return $this;
    }

    public function getSirenne(): ?string
    {
        return $this->sirenne;
    }

    public function setSirenne(string $sirenne): static
    {
        $this->sirenne = $sirenne;
        return $this;
    }

    /**
     * @return Collection<int, Quotation>
     */
    public function getQuotations(): Collection
    {
        return $this->quotations;
    }

    public function addQuotation(Quotation $quotation): static
    {
        if (!$this->quotations->contains($quotation)) {
            $this->quotations->add($quotation);
            $quotation->setWholesale($this);
        }

        return $this;
    }

    public function removeQuotation(Quotation $quotation): static
    {
        if ($this->quotations->removeElement($quotation)) {
            // set the owning side to null (unless already changed)
            if ($quotation->getWholesale() === $this) {
                $quotation->setWholesale(null);
            }
        }

        return $this;
    }
}
