<?php

namespace App\Entity;

use App\Repository\BulkQuantityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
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

#[ORM\Entity(repositoryClass: BulkQuantityRepository::class)]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    paginationClientItemsPerPage: true,
    normalizationContext: ['groups' => ['bulkQuantity:all']],
    // denormalizationContext: ['groups' => ['partnerRequest:write']],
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
class BulkQuantity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["bulkProduct:all"])]
    private ?int $id = null;

    #[ORM\Column]
    #[Groups(["bulkProduct:all"])]
    private ?int $qte = null;

    #[ORM\OneToMany(mappedBy: 'bulkQuantity', targetEntity: BulkPrice::class, cascade: ['persist', 'remove'])]
    #[Groups(["bulkProduct:all"])]
    #[ApiProperty(readableLink: true, writableLink: true)]
    private Collection $bulkPrices;

    #[ORM\ManyToOne(inversedBy: 'bulkQuantities')]
    private ?BulkProduct $bulkProduct = null;

    public function __construct()
    {
        $this->bulkPrices = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQte(): ?int
    {
        return $this->qte;
    }

    public function setQte(int $qte): static
    {
        $this->qte = $qte;

        return $this;
    }

    /**
     * @return Collection<int, BulkPrice>
     */
    public function getBulkPrices(): Collection
    {
        return $this->bulkPrices;
    }

    public function addBulkPrice(BulkPrice $bulkPrice): static
    {
        if (!$this->bulkPrices->contains($bulkPrice)) {
            $this->bulkPrices->add($bulkPrice);
            $bulkPrice->setBulkQuantity($this);
        }

        return $this;
    }

    public function removeBulkPrice(BulkPrice $bulkPrice): static
    {
        if ($this->bulkPrices->removeElement($bulkPrice)) {
            // set the owning side to null (unless already changed)
            if ($bulkPrice->getBulkQuantity() === $this) {
                $bulkPrice->setBulkQuantity(null);
            }
        }

        return $this;
    }

    public function getBulkProduct(): ?BulkProduct
    {
        return $this->bulkProduct;
    }

    public function setBulkProduct(?BulkProduct $bulkProduct): static
    {
        $this->bulkProduct = $bulkProduct;

        return $this;
    }
}
