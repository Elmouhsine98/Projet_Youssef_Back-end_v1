<?php

namespace App\Entity;

use App\Repository\PackTranslateRepository;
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
use Doctrine\DBAL\Types\Types;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Serializer\Annotation\Groups;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[ORM\Entity(repositoryClass: PackTranslateRepository::class)]
#[Vich\Uploadable]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[
    ApiResource(
        paginationClientItemsPerPage: true,
        normalizationContext: ['groups' => ['packTranslate:all']],
        operations: [
            new GetCollection(
                security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_PACK_TRANSLATES')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Get(
                security: "is_granted('ACCESS_ROUTE', 'SHOW_PACK_TRANSLATE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Post(
                security: "is_granted('ACCESS_ROUTE', 'ADD_PACK_TRANSLATE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Put(
                security: "is_granted('ACCESS_ROUTE', 'UPDATE_PACK_TRANSLATE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Delete(
                security: "is_granted('ACCESS_ROUTE', 'DELETE_PACK_TRANSLATE')",
                securityMessage: 'You are not authorized to access this resource.',
            )
        ]
    )
]
class PackTranslate
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["pack:all", "packTranslate:all"])]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["pack:all", "packTranslate:all"])]
    private ?string $title = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["pack:all", "packTranslate:all"])]
    private ?string $slug = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["pack:all", "packTranslate:all"])]
    private ?string $image = null;

    #[Vich\UploadableField(mapping: "pack_images", fileNameProperty: "image")]
    private ?File $imageFile = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["pack:all", "packTranslate:all"])]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["pack:all", "packTranslate:all"])]
    private ?string $howToUse = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["pack:all", "packTranslate:all"])]
    private ?string $ingredients = null;

    #[ORM\ManyToOne(inversedBy: 'packTranslates')]
    #[Groups(["pack:all", "packTranslate:all"])]
    private ?Language $language = null;

    #[ORM\ManyToOne(inversedBy: 'packTranslates')]
    private ?Pack $pack = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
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
        return 'uploads/pack_images/' . $this->image;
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

    public function getPack(): ?Pack
    {
        return $this->pack;
    }

    public function setPack(?Pack $pack): self
    {
        $this->pack = $pack;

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
