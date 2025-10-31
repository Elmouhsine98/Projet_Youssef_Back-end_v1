<?php

namespace App\Entity;

use App\Repository\WholesaleQuantityRepository;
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

#[ORM\Entity(repositoryClass: WholesaleQuantityRepository::class)]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    paginationClientItemsPerPage: true,
    normalizationContext: ['groups' => ['wholesaleQuantity:all']],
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
class WholesaleQuantity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["wholesaleProduct:all"])]
    private ?int $id = null;

    #[ORM\Column]
    #[Groups(["wholesaleProduct:all"])]
    private ?int $qte = null;

    #[ORM\ManyToOne(inversedBy: 'wholesaleQuantities')]
    private ?WholesaleProduct $wholesaleProduct = null;

    #[ORM\OneToMany(mappedBy: 'wholesaleQuantity', targetEntity: WholesalePrice::class, cascade: ['persist', 'remove'])]
    #[Groups(["wholesaleProduct:all"])]
    #[ApiProperty(readableLink: true, writableLink: true)]
    private Collection $wholesalePrices;

    public function __construct()
    {
        $this->wholesalePrices = new ArrayCollection();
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

    public function getWholesaleProduct(): ?WholesaleProduct
    {
        return $this->wholesaleProduct;
    }

    public function setWholesaleProduct(?WholesaleProduct $wholesaleProduct): static
    {
        $this->wholesaleProduct = $wholesaleProduct;

        return $this;
    }

    /**
     * @return Collection<int, WholesalePrice>
     */
    public function getWholesalePrices(): Collection
    {
        return $this->wholesalePrices;
    }

    public function addWholesalePrice(WholesalePrice $wholesalePrice): static
    {
        if (!$this->wholesalePrices->contains($wholesalePrice)) {
            $this->wholesalePrices->add($wholesalePrice);
            $wholesalePrice->setWholesaleQuantity($this);
        }

        return $this;
    }

    public function removeWholesalePrice(WholesalePrice $wholesalePrice): static
    {
        if ($this->wholesalePrices->removeElement($wholesalePrice)) {
            // set the owning side to null (unless already changed)
            if ($wholesalePrice->getWholesaleQuantity() === $this) {
                $wholesalePrice->setWholesaleQuantity(null);
            }
        }

        return $this;
    }
}
