<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Delete;
use App\Repository\CategoryRepository;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Serializer\Filter\PropertyFilter;
use App\Controller\CategoryController;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use App\State\Provider\CategoryProvider;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Serializer\Annotation\MaxDepth;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[ORM\Entity(repositoryClass: CategoryRepository::class)]
#[Vich\Uploadable]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiFilter(
    PropertyFilter::class,
    arguments: [
        'parameterName' => 'prop'
    ]
)]
#[ApiFilter(
    OrderFilter::class,
    arguments: [
        'orderParameterName' => 'order'
    ]
)]
#[ApiResource(
    normalizationContext: ['groups' => ['category:all']],
    operations: [
        new GetCollection(
            // provider: CategoryProvider::class,
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_CATEGORIES')",
            // securityMessage: 'You are not authorized to access this resource.'
        ),
        new Get(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_CATEGORY')",
            // securityMessage: 'You are not authorized to access this resource.'
        ),
        new Post(
            deserialize: false,
            controller: CategoryController::class,
            security: "is_granted('ACCESS_ROUTE', 'ADD_CATEGORY')",
            securityMessage: 'You are not authorized to access this resource.'
        ),
        new Put(
            deserialize: false,
            controller: CategoryController::class . '::__invokePUT',
            security: "is_granted('ACCESS_ROUTE', 'UPDATE_CATEGORY')",
            securityMessage: 'You are not authorized to access this resource.'
        ),
        new Delete(
            security: "is_granted('ACCESS_ROUTE', 'DELETE_CATEGORY')",
            securityMessage: 'You are not authorized to access this resource.'
        )
    ]
)]
class Category
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["product:all", "category:all"])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'subCategory')]
    // #[Groups(["category:all"])]
    // #[MaxDepth(1)]
    private ?self $parent = null;

    #[ORM\OneToMany(mappedBy: 'parent', targetEntity: self::class, cascade: ["remove"])]
    #[Groups(["product:all", "category:all"])]
    #[MaxDepth(1)]
    private Collection $subCategory;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["product:all", "category:all"])]
    private ?string $image = null;

    #[Vich\UploadableField(mapping: "category_images", fileNameProperty: "image")]
    private ?File $imageFile = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["product:all", "category:all"])]
    private ?string $banner = null;

    #[Vich\UploadableField(mapping: "category_banners", fileNameProperty: "banner")]
    private ?File $bannerFile = null;

    #[ORM\ManyToMany(targetEntity: Product::class, mappedBy: 'category', cascade: ['remove'])]
    private Collection $products;

    /**
     * @var Collection<int, CategoryTranslate>
     */
    #[ORM\OneToMany(mappedBy: 'category', targetEntity: CategoryTranslate::class, cascade: ['persist', 'remove'])]
    #[Groups(["category:all", "product:all"])]
    #[ApiProperty(writableLink: true, readableLink: true)]
    #[MaxDepth(1)]
    private Collection $categoryTranslates;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $updatedAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["category:all"])]
    private ?int $position = null;


    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
        $this->subCategory = new ArrayCollection();
        $this->products = new ArrayCollection();
        $this->categoryTranslates = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId($id)
    {
        $this->id = $id;

        return $this;
    }

    public function getImage(): ?string
    {
        return 'uploads/category_images/' . $this->image;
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


    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function setParent(?self $parent): self
    {
        $this->parent = $parent;

        return $this;
    }

    /**
     * @return Collection<int, self>
     */
    public function getSubCategory(): Collection
    {
        return $this->subCategory;
    }

    public function addSubCategory(self $subCategory): self
    {
        if (!$this->subCategory->contains($subCategory)) {
            $this->subCategory->add($subCategory);
            $subCategory->setParent($this);
        }

        return $this;
    }

    public function removeSubCategory(self $subCategory): self
    {
        if ($this->subCategory->removeElement($subCategory)) {
            // set the owning side to null (unless already changed)
            if ($subCategory->getParent() === $this) {
                $subCategory->setParent(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Product>
     */
    public function getProducts(): Collection
    {
        return $this->products;
    }

    public function addProduct(Product $product): self
    {
        if (!$this->products->contains($product)) {
            $this->products->add($product);
            $product->addCategory($this);
        }

        return $this;
    }

    public function removeProduct(Product $product): self
    {
        if ($this->products->removeElement($product)) {
            $product->removeCategory($this);
        }

        return $this;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getBanner(): ?string
    {
        return 'uploads/category_banners/' . $this->banner;
    }

    public function setBanner(?string $banner): static
    {
        $this->banner = $banner;

        return $this;
    }

    public function getBannerFile(): ?File
    {
        return $this->bannerFile;
    }

    public function setBannerFile(?File $bannerFile = null): void
    {
        $this->bannerFile = $bannerFile;
    }

    /**
     * @return Collection<int, CategoryTranslate>
     */
    public function getCategoryTranslates(): Collection
    {
        return $this->categoryTranslates;
    }

    public function addCategoryTranslate(CategoryTranslate $categoryTranslate): static
    {
        if (!$this->categoryTranslates->contains($categoryTranslate)) {
            $this->categoryTranslates->add($categoryTranslate);
            $categoryTranslate->setCategory($this);
        }

        return $this;
    }

    public function removeCategoryTranslate(CategoryTranslate $categoryTranslate): static
    {
        if ($this->categoryTranslates->removeElement($categoryTranslate)) {
            // set the owning side to null (unless already changed)
            if ($categoryTranslate->getCategory() === $this) {
                $categoryTranslate->setCategory(null);
            }
        }

        return $this;
    }

    // New method to get translations for a specific language
    public function getCategoryTranslatesByLanguage(int $languageId): Collection
    {
        return $this->categoryTranslates->filter(function (CategoryTranslate $translate) use ($languageId) {
            return $translate->getLanguage()->getId() === $languageId;
        });
    }

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(?int $position): static
    {
        $this->position = $position;

        return $this;
    }
}
