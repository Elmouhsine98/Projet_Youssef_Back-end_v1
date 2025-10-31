<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Put;
use App\Controller\BrandController;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use App\Repository\BrandRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\DBAL\Types\Types;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Serializer\Annotation\Groups;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[ORM\Entity(repositoryClass: BrandRepository::class)]
#[Vich\Uploadable]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    normalizationContext: ['groups' => ['brand:all']],
    operations: [
        new GetCollection(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_BRAND')",
            // securityMessage: 'You are not authorized to access this resource.'
        ),
        new Get(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_BRAND')",
            // securityMessage: 'You are not authorized to access this resource.'
        ),
        new Post(
            deserialize: false,
            controller: BrandController::class,
            security: "is_granted('ACCESS_ROUTE', 'ADD_BRAND')",
            securityMessage: 'You are not authorized to access this resource.'
        ),
        new Put(
            deserialize: false,
            controller: BrandController::class . '::updateBrand',
            security: "is_granted('ACCESS_ROUTE', 'UPDATE_BRAND')",
            securityMessage: 'You are not authorized to access this resource.'
        ),
        new Delete(
            security: "is_granted('ACCESS_ROUTE', 'DELETE_BRAND')",
            securityMessage: 'You are not authorized to access this resource.'
        )
    ]
)]
class Brand
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['brand:all'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['brand:all'])]
    private ?string $title = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['brand:all'])]
    private ?string $slug = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['brand:all'])]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['brand:all'])]
    private ?string $logo = null;

    #[Vich\UploadableField(mapping: "brand_logos", fileNameProperty: "logo")]
    private ?File $logoFile = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['brand:all'])]
    private ?string $image = null;

    #[Vich\UploadableField(mapping: "brand_images", fileNameProperty: "image")]
    private ?File $imageFile = null;

    #[ORM\Column(nullable: true)]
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

    public function setId($id)
    {
        $this->id = $id;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;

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

    public function getLogo(): ?string
    {
        return $this->logo;
    }

    public function setLogo(?string $logo): self
    {
        $this->logo = $logo;

        return $this;
    }

    public function getLogoFile(): ?File
    {
        return  $this->logoFile;
    }

    public function setLogoFile(?File $logoFile = null): void
    {
        $this->logoFile = $logoFile;
    }

    public function getImage(): ?string
    {
        return $this->image;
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


    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(?string $slug): self
    {
        $this->slug = $slug;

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
}
