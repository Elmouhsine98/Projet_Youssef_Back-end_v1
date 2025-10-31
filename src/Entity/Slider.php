<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use App\Repository\SliderRepository;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Put;
use App\Controller\SliderController;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use DateTimeImmutable;
use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: SliderRepository::class)]
#[Vich\Uploadable]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    normalizationContext: ['groups' => ['slider:all']],
    operations: [
        new GetCollection(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_SLIDERS')",
            // securityMessage: 'You are not authorized to access this resource.'
        ),
        new Get(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_SLIDER')",
            // securityMessage: 'You are not authorized to access this resource.'
        ),
        new Post(
            deserialize: false,
            controller: SliderController::class,
            security: "is_granted('ACCESS_ROUTE', 'ADD_SLIDER')",
            securityMessage: 'You are not authorized to access this resource.'
        ),
        new Put(
            deserialize: false,
            controller: SliderController::class . '::__invokePUT',
            security: "is_granted('ACCESS_ROUTE', 'UPDATE_SLIDER')",
            securityMessage: 'You are not authorized to access this resource.'
        ),
        new Delete(
            security: "is_granted('ACCESS_ROUTE', 'DELETE_SLIDER')",
            securityMessage: 'You are not authorized to access this resource.'
        )
    ]
)]
class Slider
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['product:all', 'slider:all'])]
    private ?int $id = null;

    // #[ORM\Column(length: 255)]
    // #[Groups(['product:all', 'slider:all'])]
    // private ?string $title = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['product:all', 'slider:all'])]
    private ?string $image = null;

    #[Vich\UploadableField(mapping: "slider_images", fileNameProperty: "image")]
    private ?File $imageFile = null;

    // #[ORM\Column(length: 255, nullable: true)]
    // #[Groups(['product:all', 'slider:all'])]
    // private ?string $slug = null;

    // #[ORM\ManyToOne(inversedBy: 'sliders')]
    // #[Groups(['product:all', 'slider:all'])]
    // private ?Product $product = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['product:all', 'slider:all'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['product:all', 'slider:all'])]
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

    // public function getTitle(): ?string
    // {
    //     return $this->title;
    // }

    // public function setTitle(string $title): self
    // {
    //     $this->title = $title;

    //     return $this;
    // }

    public function getImage(): ?string
    {
        return 'uploads/slider_images/' . $this->image;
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

    // public function getSlug(): ?string
    // {
    //     return $this->slug;
    // }

    // public function setSlug(?string $slug): self
    // {
    //     $this->slug = $slug;

    //     return $this;
    // }

    // public function getProduct(): ?Product
    // {
    //     return $this->product;
    // }

    // public function setProduct(?Product $product): self
    // {
    //     $this->product = $product;

    //     return $this;
    // }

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
