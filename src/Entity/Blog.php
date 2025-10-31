<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
use App\Repository\BlogRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use App\Controller\BlogController;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: BlogRepository::class)]
#[Vich\Uploadable]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[
    ApiResource(
        paginationClientItemsPerPage: true,
        normalizationContext: ['groups' => ['blog:all']],
        operations: [
            new GetCollection(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_BLOGS')",
                // securityMessage: 'You are not authorized to access this resource.'
            ),
            new Get(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_BLOG')",
                // securityMessage: 'You are not authorized to access this resource.'
            ),
            new Post(
                deserialize: false,
                controller: BlogController::class,
                security: "is_granted('ACCESS_ROUTE', 'ADD_BLOG')",
                securityMessage: 'You are not authorized to access this resource.'
            ),
            new Put(
                deserialize: false,
                controller: BlogController::class,
                security: "is_granted('ACCESS_ROUTE', 'UPDATE_BLOG')",
                securityMessage: 'You are not authorized to access this resource.'
            ),
            new Delete(
                security: "is_granted('ACCESS_ROUTE', 'DELETE_BLOG')",
                securityMessage: 'You are not authorized to access this resource.'
            )
        ]
    )
]
class Blog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["blog:all"])]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["blog:all"])]
    private ?string $author = null;

    #[ORM\OneToMany(mappedBy: 'blog', targetEntity: BlogTranslate::class, cascade: ['persist', 'remove'])]
    #[ApiProperty(readableLink: true)]
    #[Groups(["blog:all"])]
    private Collection $blogTranslates;

    #[ORM\Column(nullable: true)]
    #[Groups(["blog:all"])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["blog:all"])]
    private ?\DateTimeImmutable $updatedAt = null;


    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
        $this->blogTranslates = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAuthor(): ?string
    {
        return $this->author;
    }

    public function setAuthor(?string $author): self
    {
        $this->author = $author;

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

    public function addBlogTranslates(BlogTranslate $blogTranslates): static
    {
        if (!$this->blogTranslates->contains($blogTranslates)) {
            $this->blogTranslates->add($blogTranslates);
            $blogTranslates->setBlog($this);
        }

        return $this;
    }

    public function removeBlogTranslate(BlogTranslate $blogTranslates): static
    {
        if ($this->blogTranslates->removeElement($blogTranslates)) {
            // set the owning side to null (unless already changed)
            if ($blogTranslates->getBlog() === $this) {
                $blogTranslates->setBlog(null);
            }
        }

        return $this;
    }
}
