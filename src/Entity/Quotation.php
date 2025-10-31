<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
use App\Repository\QuotationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Delete;
use App\Enum\QuotationPaymentMethod;
use App\Enum\QuotationStatus;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use DateTimeImmutable;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: QuotationRepository::class)]
#[UniqueEntity(fields: ['reference'], message: 'reference duplicated')]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    paginationClientItemsPerPage: true,
    normalizationContext: ['groups' => ['quotation:all']],
    denormalizationContext: ['groups' => ['quotation:write']],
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
class Quotation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["quotation:all", "quotation:write"])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'quotations')]
    #[Groups(["quotation:all", "quotation:write"])]
    private ?Wholesale $wholesale = null;

    #[ORM\OneToMany(mappedBy: 'quotation', targetEntity: QuotationItem::class, cascade: ['persist', 'remove'])]
    /** @var Collection<quotationItem> $quotationItems*/
    #[ApiProperty(writableLink: true)]
    #[Groups(["quotation:all", "quotation:write"])]
    private Collection $quotationItems;

    #[ORM\Column(length: 255)]
    #[Groups(["quotation:all", "quotation:write"])]
    private ?string $reference = null;

    #[ORM\Column(length: 255, enumType: QuotationStatus::class)]
    #[Groups(["quotation:all", "quotation:write"])]
    private ?QuotationStatus $status = null;

    #[ORM\Column]
    #[Groups(["quotation:all", "quotation:write"])]
    private ?float $totalHT = null;

    #[ORM\Column]
    #[Groups(["quotation:all", "quotation:write"])]
    private ?float $totalTTC = null;

    #[ORM\Column]
    #[Groups(["quotation:all", "quotation:write"])]
    private ?int $quantity = null;

    #[ORM\Column(length: 255, nullable: true, enumType: QuotationPaymentMethod::class)]
    #[Groups(["order:all", 'order:write'])]
    private ?QuotationPaymentMethod $paymentMethod = null;

    #[ORM\Column]
    #[Groups(["quotation:all", "quotation:write"])]
    private ?int $tva = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["quotation:all", "quotation:write"])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\ManyToOne(inversedBy: 'quotations')]
    #[Groups(["quotation:all", "quotation:write"])]
    private ?Language $language = null;

    #[ORM\Column(length: 255)]
    #[Groups(["quotation:all", "quotation:write"])]
    private ?string $currency = null;

    #[ORM\Column]
    #[Groups(["quotation:all", "quotation:write"])]
    private ?int $shipping = 0;

    public function __construct()
    {
        $this->status = QuotationStatus::PENDING;
        $this->createdAt = new DateTimeImmutable();
        $this->quotationItems = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWholesale(): ?Wholesale
    {
        return $this->wholesale;
    }

    public function setWholesale(?Wholesale $wholesale): static
    {
        $this->wholesale = $wholesale;

        return $this;
    }

    public function getStatus(): ?QuotationStatus
    {
        return $this->status;
    }

    public function setStatus(QuotationStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    /**
     * @return Collection<int, QuotationItem>
     */
    public function getQuotationItems(): Collection
    {
        return $this->quotationItems;
    }

    public function addQuotationItem(QuotationItem $quotationItem): static
    {
        if (!$this->quotationItems->contains($quotationItem)) {
            $this->quotationItems->add($quotationItem);
            $quotationItem->setQuotation($this);
        }

        return $this;
    }

    public function removeQuotationItem(QuotationItem $quotationItem): static
    {
        if ($this->quotationItems->removeElement($quotationItem)) {
            // set the owning side to null (unless already changed)
            if ($quotationItem->getQuotation() === $this) {
                $quotationItem->setQuotation(null);
            }
        }

        return $this;
    }

    public function getTotalHT(): ?float
    {
        return $this->totalHT;
    }

    public function setTotalHT(float $totalHT): static
    {
        $this->totalHT = $totalHT;

        return $this;
    }

    public function getTotalTTC(): ?float
    {
        return $this->totalTTC;
    }

    public function setTotalTTC(float $totalTTC): static
    {
        $this->totalTTC = $totalTTC;

        return $this;
    }

    public function getQuantity(): ?int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getPaymentMethod(): ?QuotationPaymentMethod
    {
        return $this->paymentMethod;
    }

    public function setPaymentMethod(QuotationPaymentMethod $paymentMethod): self
    {
        $this->paymentMethod = $paymentMethod;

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

    public function getTva(): ?int
    {
        return $this->tva;
    }

    public function setTva(int $tva): static
    {
        $this->tva = $tva;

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

    public function getLanguage(): ?Language
    {
        return $this->language;
    }

    public function setLanguage(?Language $language): static
    {
        $this->language = $language;

        return $this;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): static
    {
        $this->currency = $currency;

        return $this;
    }

    public function getShipping(): ?int
    {
        return $this->shipping;
    }

    public function setShipping(int $shipping): static
    {
        $this->shipping = $shipping;

        return $this;
    }
}
