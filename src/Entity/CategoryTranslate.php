<?php

namespace App\Entity;

use App\Repository\CategoryTranslateRepository;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use Doctrine\DBAL\Types\Types;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Serializer\Annotation\MaxDepth;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[ORM\Entity(repositoryClass: CategoryTranslateRepository::class)]
#[Vich\Uploadable]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[
    ApiResource(
        paginationClientItemsPerPage: true,
        normalizationContext: ['groups' => ['categoryTranslate:all']],
        operations: [
            new GetCollection(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_CATEGORY_TRANSLATES')",
                // securityMessage: 'You are not authorized to access this resource.',
            ),
            new Get(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_CATEGORY_TRANSLATE')",
                // securityMessage: 'You are not authorized to access this resource.',
            ),
            new Post(
                security: "is_granted('ACCESS_ROUTE', 'ADD_CATEGORY_TRANSLATE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Put(
                security: "is_granted('ACCESS_ROUTE', 'UPDATE_CATEGORY_TRANSLATE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Delete(
                security: "is_granted('ACCESS_ROUTE', 'DELETE_CATEGORY_TRANSLATE')",
                securityMessage: 'You are not authorized to access this resource.',
            )
        ]
    )
]
class CategoryTranslate
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["product:all", "category:all", 'categoryTranslate:all'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(["product:all", "category:all", 'categoryTranslate:all'])]
    private ?string $title = null;

    #[ORM\Column(length: 255)]
    #[Groups(["product:all", "category:all", 'categoryTranslate:all'])]
    private ?string $slug = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["product:all", "category:all", 'categoryTranslate:all'])]
    private ?string $description = null;

    #[ORM\ManyToOne(inversedBy: 'categoryTranslates')]
    #[Groups(["categoryTranslate:all"])]
    // #[MaxDepth(1)]
    private ?Category $category = null;

    #[ORM\ManyToOne(inversedBy: 'categoryTranslates')]
    #[Groups(["category:all", "categoryTranslate:all", "product:all"])]
    // #[MaxDepth(1)]
    private ?Language $language = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }
}
