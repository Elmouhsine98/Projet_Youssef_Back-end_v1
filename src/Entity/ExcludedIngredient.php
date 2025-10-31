<?php

namespace App\Entity;

use App\Repository\ExcludedIngredientRepository;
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
use App\Controller\ExcludedIngredientController;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Serializer\Annotation\Groups;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[ORM\Entity(repositoryClass: ExcludedIngredientRepository::class)]
#[Vich\Uploadable]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[
    ApiResource(
        paginationClientItemsPerPage: true,
        normalizationContext: ['groups' => ['excludedIngredient:all']],
        operations: [
            new GetCollection(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_PRODUCT_TRANSLATES')",
                // securityMessage: 'You are not authorized to access this resource.',
            ),
            new Get(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_PRODUCT_TRANSLATE')",
                // securityMessage: 'You are not authorized to access this resource.',
            ),
            new Post(
                deserialize: false,
                controller: ExcludedIngredientController::class,
                // security: "is_granted('ACCESS_ROUTE', 'ADD_BRAND')",
                // securityMessage: 'You are not authorized to access this resource.'
            ),
            new Put(
                deserialize: false,
                controller: ExcludedIngredientController::class . '::__invokePUT',
                // security: "is_granted('ACCESS_ROUTE', 'UPDATE_BRAND')",
                // securityMessage: 'You are not authorized to access this resource.'
            ),
            new Delete(
                // security: "is_granted('ACCESS_ROUTE', 'DELETE_PRODUCT_TRANSLATE')",
                // securityMessage: 'You are not authorized to access this resource.',
            )
        ]
    )
]
class ExcludedIngredient
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["product:all", "excludedIngredient:all"])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(["product:all", "excludedIngredient:all"])]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["product:all", "excludedIngredient:all"])]
    private ?string $image = null;

    #[Vich\UploadableField(mapping: "ingredient_images", fileNameProperty: "image")]
    private ?File $imageFile = null;

    #[ORM\ManyToMany(targetEntity: Product::class, inversedBy: 'excludedIngredients')]
    private Collection $product;

    public function __construct()
    {
        $this->product = new ArrayCollection();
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

    public function getImage(): ?string
    {
        return 'uploads/ingredient_images/' . $this->image;
    }

    public function setImage(?string $image): self
    {
        $this->image = $image;

        return $this;
    }

    public function getImageFile(): ?File
    {
        return $this->imageFile;
    }

    public function setImageFile(?File $imageFile = null): void
    {
        $this->imageFile = $imageFile;
    }

    /**
     * @return Collection<int, Product>
     */
    public function getProduct(): Collection
    {
        return $this->product;
    }

    public function addProduct(Product $product): static
    {
        if (!$this->product->contains($product)) {
            $this->product->add($product);
        }

        return $this;
    }

    public function removeProduct(Product $product): static
    {
        $this->product->removeElement($product);

        return $this;
    }
}
