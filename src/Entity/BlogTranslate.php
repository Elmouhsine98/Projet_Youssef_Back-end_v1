<?php

namespace App\Entity;

use App\Repository\BlogTranslateRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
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
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Serializer\Annotation\Groups;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[ORM\Entity(repositoryClass: BlogTranslateRepository::class)]
#[Vich\Uploadable]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[
    ApiResource(
        paginationClientItemsPerPage: true,
        normalizationContext: ['groups' => ['blogTranslate:all']],
        operations: [
            new GetCollection(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_BLOG_TRANSLATES')",
                // securityMessage: 'You are not authorized to access this resource.',
            ),
            new Get(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_BLOG_TRANSLATE')",
                // securityMessage: 'You are not authorized to access this resource.',
            ),
            new Post(
                security: "is_granted('ACCESS_ROUTE', 'ADD_BLOG_TRANSLATE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Put(
                security: "is_granted('ACCESS_ROUTE', 'UPDATE_BLOG_TRANSLATE')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Delete(
                security: "is_granted('ACCESS_ROUTE', 'DELETE_BLOG_TRANSLATE')",
                securityMessage: 'You are not authorized to access this resource.',
            )
        ]
    )
]
class BlogTranslate
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["blog:all", "blogTranslate:all"])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(["blog:all", "blogTranslate:all"])]
    private ?string $title = null;

    #[ORM\Column(length: 255)]
    #[Groups(["blog:all", "blogTranslate:all"])]
    private ?string $slug = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(["blog:all", "blogTranslate:all"])]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["blog:all", "blogTranslate:all"])]
    private ?string $image = null;

    #[Vich\UploadableField(mapping: "blog_images", fileNameProperty: "image")]
    private ?File $imageFile = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["blog:all", "blogTranslate:all"])]
    private ?string $video = null;

    #[ORM\OneToMany(mappedBy: 'blogTranslate', targetEntity: BlogImages::class)]
    #[Groups(["blog:all", "blogTranslate:all"])]
    private Collection $blogImages;

    #[ORM\ManyToOne(inversedBy: 'blogTranslates')]
    private ?Blog $blog = null;

    #[ORM\ManyToOne(inversedBy: 'blogTranslates')]
    #[Groups(["blog:all", "blogTranslate:all"])]
    private ?Language $language = null;


    public function __construct()
    {
        $this->blogImages = new ArrayCollection();
    }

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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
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

    public function getVideo(): ?string
    {
        return $this->video;
    }

    public function setVideo(?string $video): static
    {
        $this->video = $video;

        return $this;
    }

    /**
     * @return Collection<int, BlogImages>
     */
    public function getBlogImages(): Collection
    {
        return $this->blogImages;
    }

    public function addBlogImage(BlogImages $blogImage): static
    {
        if (!$this->blogImages->contains($blogImage)) {
            $this->blogImages->add($blogImage);
            $blogImage->setBlogTranslate($this);
        }

        return $this;
    }

    public function removeBlogImage(BlogImages $blogImage): static
    {
        if ($this->blogImages->removeElement($blogImage)) {
            // set the owning side to null (unless already changed)
            if ($blogImage->getBlogTranslate() === $this) {
                $blogImage->setBlogTranslate(null);
            }
        }

        return $this;
    }

    public function getBlog(): ?Blog
    {
        return $this->blog;
    }

    public function setBlog(?Blog $blog): static
    {
        $this->blog = $blog;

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
}
