<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiFilter;
use App\Repository\BlogPostImagesRepository;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Get;
use App\Controller\BlogPostImagesController;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use Symfony\Component\HttpFoundation\File\File;

#[ORM\Entity(repositoryClass: BlogPostImagesRepository::class)]
#[Vich\Uploadable]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_BLOG_POST_IMAGES')",
            // securityMessage: 'You are not authorized to access this resource.'
        ),
        new Get(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_BLOG_POST_IMAGE')",
            // securityMessage: 'You are not authorized to access this resource.'
        ),
        new Post(
            deserialize: false,
            controller: BlogPostImagesController::class,
            routeName: "add_post_image",
            security: "is_granted('ACCESS_ROUTE', 'ADD_BLOG_POST_IMAGE')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Delete(
            security: "is_granted('ACCESS_ROUTE', 'DELETE_BLOG_POST_IMAGE')",
            securityMessage: 'You are not authorized to access this resource.'
        )
    ]
)]


class BlogPostImages
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[Vich\UploadableField(mapping: "blog_post_images", fileNameProperty: "image")]
    private ?File $imageFile = null;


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
}
