<?php

namespace App\Entity;

use App\Repository\ProductTranslateRepository;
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
use App\Attribute\Loggable;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Serializer\Annotation\Groups;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[ORM\Entity(repositoryClass: ProductTranslateRepository::class)]
#[Vich\Uploadable]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[
    ApiResource(
        paginationClientItemsPerPage: true,
        normalizationContext: ['groups' => ['productTranslate:all']],
        operations: [
            new GetCollection(
                security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_PRODUCT_TRANSLATES')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Get(
                security: "is_granted('ACCESS_ROUTE', 'SHOW_PRODUCT_TRANSLATE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Post(
                security: "is_granted('ACCESS_ROUTE', 'ADD_PRODUCT_TRANSLATE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Put(
                security: "is_granted('ACCESS_ROUTE', 'UPDATE_PRODUCT_TRANSLATE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Delete(
                security: "is_granted('ACCESS_ROUTE', 'DELETE_PRODUCT_TRANSLATE')",
                securityMessage: 'You are not authorized to access this resource.',
            )
        ]
    )
]
#[Loggable]
class ProductTranslate
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["product:all", "wholesaleProduct:all", "bulkProduct:all", "pack:all", "quotation:all", "productTranslate:all"])]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["product:all", "wholesaleProduct:all", "bulkProduct:all", "productTranslate:all"])]
    private ?string $title = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["product:all", "wholesaleProduct:all", "bulkProduct:all", "productTranslate:all", "quotation:all"])]
    private ?string $fullTitle = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["product:all", "productTranslate:all"])]
    private ?string $slug = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["product:all", "pack:all", "productTranslate:all"])]
    private ?string $image = null;

    #[Vich\UploadableField(mapping: "product_images", fileNameProperty: "image")]
    private ?File $imageFile = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["product:all", "category:all"])]
    private ?string $banner = null;

    #[Vich\UploadableField(mapping: "product_banners", fileNameProperty: "banner")]
    private ?File $bannerFile = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["product:all", "productTranslate:all"])]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["product:all", "productTranslate:all"])]
    private ?string $howToUse = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["product:all", "productTranslate:all"])]
    private ?string $ingredients = null;

    #[ORM\ManyToOne(inversedBy: 'productTranslates')]
    #[Groups(["product:all", "productTranslate:all", "wholesaleProduct:all", "bulkProduct:all", "quotation:all"])]
    private ?Language $language = null;

    #[ORM\ManyToOne(inversedBy: 'productTranslates')]
    private ?Product $product = null;

    /**
     * @var Collection<int, ProductImages>
     */
    #[ORM\OneToMany(mappedBy: 'productTranslate', targetEntity: ProductImages::class, cascade: ['persist', 'remove'])]
    #[Groups(["product:all", "productTranslate:all"])]
    #[ApiProperty(readableLink: true, writableLink: true)]
    private Collection $productImages;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
        $this->productImages = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(?string $slug): self
    {
        $this->slug = $slug;

        return $this;
    }

    public function getImage(): ?string
    {
        return 'uploads/product_images/' . $this->image;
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

    public function getBanner(): ?string
    {
        return 'uploads/product_banners/' . $this->banner;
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getHowToUse(): ?string
    {
        return $this->howToUse;
    }

    public function setHowToUse(?string $howToUse): self
    {
        $this->howToUse = $howToUse;

        return $this;
    }

    public function getIngredients(): ?string
    {
        return $this->ingredients;
    }

    public function setIngredients(?string $ingredients): self
    {
        $this->ingredients = $ingredients;

        return $this;
    }

    public function getLanguage(): ?Language
    {
        return $this->language;
    }

    public function setLanguage(?Language $language): self
    {
        $this->language = $language;

        return $this;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function setProduct(?Product $product): self
    {
        $this->product = $product;

        return $this;
    }

    /**
     * @return Collection<int, ProductImages>
     */
    public function getProductImages(): Collection
    {
        return $this->productImages;
    }

    public function addProductImage(ProductImages $productImage): static
    {
        if (!$this->productImages->contains($productImage)) {
            $this->productImages->add($productImage);
            $productImage->setProductTranslate($this);
        }

        return $this;
    }

    public function removeProductImage(ProductImages $productImage): static
    {
        if ($this->productImages->removeElement($productImage)) {
            // set the owning side to null (unless already changed)
            if ($productImage->getProductTranslate() === $this) {
                $productImage->setProductTranslate(null);
            }
        }

        return $this;
    }

    public function getFullTitle(): ?string
    {
        return $this->fullTitle;
    }

    public function setFullTitle(?string $fullTitle): static
    {
        $this->fullTitle = $fullTitle;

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

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }
}
