<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiFilter;
use App\Repository\BlogImagesRepository;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use App\Controller\BlogImagesController;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: BlogImagesRepository::class)]
#[Vich\Uploadable]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[
    ApiResource(
        paginationClientItemsPerPage: true,
        normalizationContext: ['groups' => ['blogImages:all']],
        operations: [
            new GetCollection(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_BLOG_IMAGES')",
                // securityMessage: 'You are not authorized to access this resource.'
            ),
            new Get(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_BLOG_IMAGE')",
                // securityMessage: 'You are not authorized to access this resource.'
            ),
            new Post(
                deserialize: false,
                controller: BlogImagesController::class,
                security: "is_granted('ACCESS_ROUTE', 'ADD_BLOG_IMAGE')",
                securityMessage: 'You are not authorized to access this resource.'
            ),
            new Put(
                deserialize: false,
                controller: BlogImagesController::class,
                security: "is_granted('ACCESS_ROUTE', 'UPDATE_BLOG_IMAGE')",
                securityMessage: 'You are not authorized to access this resource.'
            ),
            new Delete(
                security: "is_granted('ACCESS_ROUTE', 'DELETE_BLOG_IMAGE')",
                securityMessage: 'You are not authorized to access this resource.'
            )
        ]
    )
]
class BlogImages
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["blog:all", "blogTranslate:all", "blogImages:all"])]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["blog:all", "blogTranslate:all", "blogImages:all"])]
    private ?string $image = null;

    #[Vich\UploadableField(mapping: "blog_multi_images", fileNameProperty: "image")]
    private ?File $imageFile = null;

    #[ORM\ManyToOne(inversedBy: 'blogImages')]
    private ?BlogTranslate $blogTranslate = null;

    #[ORM\Column]
    #[Groups(["blog:all", "blogTranslate:all", "blogImages:all"])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    #[Groups(["blog:all", "blogTranslate:all", "blogImages:all"])]
    private ?\DateTimeImmutable $updatedAt = null;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getBlogTranslate(): ?BlogTranslate
    {
        return $this->blogTranslate;
    }

    public function setBlogTranslate(?BlogTranslate $blogTranslate): static
    {
        $this->blogTranslate = $blogTranslate;

        return $this;
    }
}
