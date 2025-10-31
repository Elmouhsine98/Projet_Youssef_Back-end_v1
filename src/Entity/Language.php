<?php

namespace App\Entity;

use App\Repository\LanguageRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Doctrine\Orm\Filter\ExistsFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use DateTimeImmutable;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: LanguageRepository::class)]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiFilter(ExistsFilter::class, properties: ['promotions'])]
#[
    ApiResource(
        paginationClientItemsPerPage: true,
        normalizationContext: ['groups' => ['language:all']],
        operations: [
            new GetCollection(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_LANGUAGES')",
                // securityMessage: 'You are not authorized to access this resource.',
            ),
            new Get(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_LANGUAGE')",
                // securityMessage: 'You are not authorized to access this resource.',
            ),
            new Post(
                security: "is_granted('ACCESS_ROUTE', 'ADD_LANGUAGE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Put(
                security: "is_granted('ACCESS_ROUTE', 'UPDATE_LANGUAGE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Delete(
                security: "is_granted('ACCESS_ROUTE', 'DELETE_LANGUAGE')",
                securityMessage: 'You are not authorized to access this resource.',
            )
        ]
    )
]
class Language
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["language:all", "quotation:all", "wholesaleProduct:all", "bulkProduct:all", "categoryTranslate:all", "category:all", "productTranslate:all", "product:all", "pack:all", "blogTranslate:all", "blog:all"])]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["language:all", "quotation:all", "wholesaleProduct:all", "bulkProduct:all", "categoryTranslate:all", "category:all", "productTranslate:all", "product:all", "pack:all", "blogTranslate:all", "blog:all"])]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["language:all", "quotation:all", "wholesaleProduct:all", "bulkProduct:all", "categoryTranslate:all", "category:all", "productTranslate:all", "product:all", "pack:all", "blogTranslate:all", "blog:all"])]
    private ?string $code = null;

    #[ORM\OneToMany(mappedBy: 'language', targetEntity: ProductTranslate::class)]
    private Collection $productTranslates;

    #[ORM\OneToMany(mappedBy: 'language', targetEntity: PackTranslate::class)]
    private Collection $packTranslates;

    /**
     * @var Collection<int, CategoryTranslate>
     */
    #[ORM\OneToMany(mappedBy: 'language', targetEntity: CategoryTranslate::class)]
    private Collection $categoryTranslates;

    #[ORM\OneToMany(mappedBy: 'language', targetEntity: BlogTranslate::class)]
    private Collection $blogTranslates;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(mappedBy: 'language', targetEntity: Quotation::class)]
    private Collection $quotations;


    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
        $this->productTranslates = new ArrayCollection();
        $this->packTranslates = new ArrayCollection();
        $this->categoryTranslates = new ArrayCollection();
        $this->blogTranslates = new ArrayCollection();
        $this->quotations = new ArrayCollection();
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(?string $code): self
    {
        $this->code = $code;

        return $this;
    }

    /**
     * @return Collection<int, ProductTranslate>
     */
    public function getProductTranslates(): Collection
    {
        return $this->productTranslates;
    }

    public function addProductTranslate(ProductTranslate $productTranslate): self
    {
        if (!$this->productTranslates->contains($productTranslate)) {
            $this->productTranslates->add($productTranslate);
            $productTranslate->setLanguage($this);
        }

        return $this;
    }

    public function removeProductTranslate(ProductTranslate $productTranslate): self
    {
        if ($this->productTranslates->removeElement($productTranslate)) {
            // set the owning side to null (unless already changed)
            if ($productTranslate->getLanguage() === $this) {
                $productTranslate->setLanguage(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, PackTranslate>
     */
    public function getPackTranslates(): Collection
    {
        return $this->packTranslates;
    }

    public function addPackTranslate(PackTranslate $packTranslate): self
    {
        if (!$this->packTranslates->contains($packTranslate)) {
            $this->packTranslates->add($packTranslate);
            $packTranslate->setLanguage($this);
        }

        return $this;
    }

    public function removePackTranslate(PackTranslate $packTranslate): self
    {
        if ($this->packTranslates->removeElement($packTranslate)) {
            // set the owning side to null (unless already changed)
            if ($packTranslate->getLanguage() === $this) {
                $packTranslate->setLanguage(null);
            }
        }

        return $this;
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
            $categoryTranslate->setLanguage($this);
        }

        return $this;
    }

    public function removeCategoryTranslate(CategoryTranslate $categoryTranslate): static
    {
        if ($this->categoryTranslates->removeElement($categoryTranslate)) {
            // set the owning side to null (unless already changed)
            if ($categoryTranslate->getLanguage() === $this) {
                $categoryTranslate->setLanguage(null);
            }
        }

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

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    /**
     * @return Collection<int, BlogTranslate>
     */
    public function getBlogTranslates(): Collection
    {
        return $this->blogTranslates;
    }

    public function addBlogTranslate(BlogTranslate $blogTranslate): static
    {
        if (!$this->blogTranslates->contains($blogTranslate)) {
            $this->blogTranslates->add($blogTranslate);
            $blogTranslate->setLanguage($this);
        }

        return $this;
    }

    public function removeBlogTranslate(BlogTranslate $blogTranslate): static
    {
        if ($this->blogTranslates->removeElement($blogTranslate)) {
            // set the owning side to null (unless already changed)
            if ($blogTranslate->getLanguage() === $this) {
                $blogTranslate->setLanguage(null);
            }
        }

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
            $quotation->setLanguage($this);
        }

        return $this;
    }

    public function removeQuotation(Quotation $quotation): static
    {
        if ($this->quotations->removeElement($quotation)) {
            // set the owning side to null (unless already changed)
            if ($quotation->getLanguage() === $this) {
                $quotation->setLanguage(null);
            }
        }

        return $this;
    }
}
