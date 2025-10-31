<?php

namespace App\Entity;

use App\Repository\ProductImagesRepository;
use Doctrine\ORM\Mapping as ORM;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Controller\ProductImagesController;
use DateTimeImmutable;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: ProductImagesRepository::class)]
#[Vich\Uploadable]
#[
    ApiResource(
        operations: [
            new GetCollection(
                security: "is_granted('ACCESS_ROUTE', 'SHOW_PRODUCT_IMAGES')",
                securityMessage: 'You are not authorized to access this resource.'
            ),
            new Get(
                security: "is_granted('ACCESS_ROUTE', 'SHOW_PRODUCT_IMAGE')",
                securityMessage: 'You are not authorized to access this resource.'
            ),
            new Post(
                deserialize: false,
                controller: ProductImagesController::class,
                security: "is_granted('ACCESS_ROUTE', 'ADD_PRODUCT_IMAGE')",
                securityMessage: 'You are not authorized to access this resource.'
            ),
            new Put(
                deserialize: false,
                controller: ProductImagesController::class . '::updateProductImages',
                security: "is_granted('ACCESS_ROUTE', 'UPDATE_PRODUCT_IMAGE')",
                securityMessage: 'You are not authorized to access this resource.'
            ),
            new Delete(
                security: "is_granted('ACCESS_ROUTE', 'DELETE_PRODUCT_IMAGE')",
                securityMessage: 'You are not authorized to access this resource.'
            )
        ]
    )
]
class ProductImages
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["product:all", "productTranslate:all"])]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["product:all", "productTranslate:all"])]
    private ?string $image = null;

    #[Vich\UploadableField(mapping: "product_multi_images", fileNameProperty: "image")]
    #[Groups(["product:all", "productTranslate:all"])]
    private ?File $imageFile = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["product:all", "productTranslate:all"])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["product:all", "productTranslate:all"])]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\ManyToOne(inversedBy: 'productImages')]
    private ?ProductTranslate $productTranslate = null;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getImage(): ?string
    {
        return 'uploads/product_multi_images/' . $this->image;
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

    public function getProductTranslate(): ?ProductTranslate
    {
        return $this->productTranslate;
    }

    public function setProductTranslate(?ProductTranslate $productTranslate): static
    {
        $this->productTranslate = $productTranslate;

        return $this;
    }
}
