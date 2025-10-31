<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiFilter;
use App\Repository\SocialMediaRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Delete;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: SocialMediaRepository::class)]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    normalizationContext: ['groups' => ['socialMedia:all']],
    operations: [
        new GetCollection(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_SOCIAL_MEDIA')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Get(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_SOCIAL_MEDIA')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Post(
            security: "is_granted('ACCESS_ROUTE', 'ADD_SOCIAL_MEDIA')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Put(
            security: "is_granted('ACCESS_ROUTE', 'UPDATE_SOCIAL_MEDIA')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Delete(
            security: "is_granted('ACCESS_ROUTE', 'DELETE_SOCIAL_MEDIA')",
            securityMessage: 'You are not authorized to access this resource.',
        )
    ]
)]
class SocialMedia
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["socialMedia:all", "websiteInfo:all"])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(["socialMedia:all", "websiteInfo:all"])]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(["socialMedia:all", "websiteInfo:all"])]
    private ?string $url = null;

    #[ORM\ManyToOne(inversedBy: 'socialMedia')]
    private ?WebsiteInfo $websiteInfo = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(string $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function getWebsiteInfo(): ?WebsiteInfo
    {
        return $this->websiteInfo;
    }

    public function setWebsiteInfo(?WebsiteInfo $websiteInfo): static
    {
        $this->websiteInfo = $websiteInfo;

        return $this;
    }
}
