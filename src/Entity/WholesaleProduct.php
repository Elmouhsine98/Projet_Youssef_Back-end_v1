<?php

namespace App\Entity;

use App\Repository\WholesaleProductRepository;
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

#[ORM\Entity(repositoryClass: WholesaleProductRepository::class)]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    paginationClientItemsPerPage: true,
    normalizationContext: ['groups' => ['wholesaleProduct:all']],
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
class WholesaleProduct
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["wholesaleProduct:all"])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'wholesaleProducts')]
    #[Groups(["wholesaleProduct:all"])]
    private ?Product $product = null;

    #[ORM\OneToMany(mappedBy: 'wholesaleProduct', targetEntity: WholesaleQuantity::class, cascade: ['persist', 'remove'])]
    #[Groups(["wholesaleProduct:all"])]
    #[ApiProperty(readableLink: true, writableLink: true)]
    private Collection $wholesaleQuantities;

    public function __construct()
    {
        $this->wholesaleQuantities = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function setProduct(?Product $product): static
    {
        $this->product = $product;

        return $this;
    }

    /**
     * @return Collection<int, WholesaleQuantity>
     */
    public function getWholesaleQuantities(): Collection
    {
        return $this->wholesaleQuantities;
    }

    public function addWholesaleQuantity(WholesaleQuantity $wholesaleQuantity): static
    {
        if (!$this->wholesaleQuantities->contains($wholesaleQuantity)) {
            $this->wholesaleQuantities->add($wholesaleQuantity);
            $wholesaleQuantity->setWholesaleProduct($this);
        }

        return $this;
    }

    public function removeWholesaleQuantity(WholesaleQuantity $wholesaleQuantity): static
    {
        if ($this->wholesaleQuantities->removeElement($wholesaleQuantity)) {
            // set the owning side to null (unless already changed)
            if ($wholesaleQuantity->getWholesaleProduct() === $this) {
                $wholesaleQuantity->setWholesaleProduct(null);
            }
        }

        return $this;
    }
}
