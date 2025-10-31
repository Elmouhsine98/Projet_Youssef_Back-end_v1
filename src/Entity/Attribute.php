<?php

namespace App\Entity;

use App\Repository\AttributeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use DateTimeImmutable;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: AttributeRepository::class)]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[
    ApiResource(
        paginationClientItemsPerPage: true,
        operations: [
            new GetCollection(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_ATTRIBUTES')",
                // securityMessage: 'You are not authorized to access this resource.',
            ),
            new Get(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_ATTRIBUTE')",
                // securityMessage: 'You are not authorized to access this resource.',
            ),
            new Post(
                security: "is_granted('ACCESS_ROUTE', 'ADD_ATTRIBUTE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Put(
                security: "is_granted('ACCESS_ROUTE', 'UPDATE_ATTRIBUTE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Delete(
                security: "is_granted('ACCESS_ROUTE', 'DELETE_ATTRIBUTE')",
                securityMessage: 'You are not authorized to access this resource.',
            )
        ]
    )
]
class Attribute
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["promotion:all", "product:all", "order:all", "offlineOrder:all", "offlineOrderItem:all"])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(["promotion:all", "product:all", "order:all", "offlineOrder:all", "offlineOrderItem:all"])]
    private ?string $name = null;

    #[ORM\OneToMany(mappedBy: 'attribute', targetEntity: ProductAttribute::class, cascade: ['persist', 'remove'])]
    #[ApiProperty(readableLink: true)]
    private Collection $productAttributes;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
        $this->productAttributes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    /**
     * @return Collection<int, ProductAttribute>
     */
    public function getProductAttributes(): Collection
    {
        return $this->productAttributes;
    }

    public function addProductAttribute(ProductAttribute $productAttribute): static
    {
        if (!$this->productAttributes->contains($productAttribute)) {
            $this->productAttributes->add($productAttribute);
            $productAttribute->setAttribute($this);
        }

        return $this;
    }

    public function removeProductAttribute(ProductAttribute $productAttribute): static
    {
        if ($this->productAttributes->removeElement($productAttribute)) {
            // set the owning side to null (unless already changed)
            if ($productAttribute->getAttribute() === $this) {
                $productAttribute->setAttribute(null);
            }
        }

        return $this;
    }
}
