<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiFilter;
use App\Repository\WebsiteInfoRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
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
use DateTimeImmutable;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: WebsiteInfoRepository::class)]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiResource(
    normalizationContext: ['groups' => ['websiteInfo:all']],
    operations: [
        new GetCollection(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_WEBSITE_INFO')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Get(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_WEBSITE_INFO')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Post(
            security: "is_granted('ACCESS_ROUTE', 'ADD_WEBSITE_INFO')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Put(
            security: "is_granted('ACCESS_ROUTE', 'UPDATE_WEBSITE_INFO')",
            securityMessage: 'You are not authorized to access this resource.',
        ),
        new Delete(
            security: "is_granted('ACCESS_ROUTE', 'DELETE_WEBSITE_INFO')",
            securityMessage: 'You are not authorized to access this resource.',
        )
    ]
)]
class WebsiteInfo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["socialMedia:all", "websiteInfo:all"])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(["socialMedia:all", "websiteInfo:all"])]
    private ?string $primaryPhone = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["socialMedia:all", "websiteInfo:all"])]
    private ?string $secondaryPhone = null;

    #[ORM\Column(length: 255)]
    #[Groups(["socialMedia:all", "websiteInfo:all"])]
    private ?string $primaryEmail = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["socialMedia:all", "websiteInfo:all"])]
    private ?string $secondaryEmail = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(["socialMedia:all", "websiteInfo:all"])]
    private ?string $address = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(["socialMedia:all", "websiteInfo:all"])]
    private ?string $workingTime = null;

    #[ORM\Column]
    #[Groups(["socialMedia:all", "websiteInfo:all"])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["socialMedia:all", "websiteInfo:all"])]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(mappedBy: 'websiteInfo', targetEntity: SocialMedia::class)]
    #[Groups(["websiteInfo:all"])]
    private Collection $socialMedia;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(["socialMedia:all", "websiteInfo:all"])]
    private ?string $emails = null;

    public function __construct()
    {
        $this->createdAt = new  DateTimeImmutable();
        $this->socialMedia = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPrimaryPhone(): ?string
    {
        return $this->primaryPhone;
    }

    public function setPrimaryPhone(string $primaryPhone): static
    {
        $this->primaryPhone = $primaryPhone;

        return $this;
    }

    public function getSecondaryPhone(): ?string
    {
        return $this->secondaryPhone;
    }

    public function setSecondaryPhone(?string $secondaryPhone): static
    {
        $this->secondaryPhone = $secondaryPhone;

        return $this;
    }

    public function getPrimaryEmail(): ?string
    {
        return $this->primaryEmail;
    }

    public function setPrimaryEmail(string $primaryEmail): static
    {
        $this->primaryEmail = $primaryEmail;

        return $this;
    }

    public function getSecondaryEmail(): ?string
    {
        return $this->secondaryEmail;
    }

    public function setSecondaryEmail(?string $secondaryEmail): static
    {
        $this->secondaryEmail = $secondaryEmail;

        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(string $address): static
    {
        $this->address = $address;

        return $this;
    }

    public function getWorkingTime(): ?string
    {
        return $this->workingTime;
    }

    public function setWorkingTime(string $workingTime): static
    {
        $this->workingTime = $workingTime;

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

    /**
     * @return Collection<int, SocialMedia>
     */
    public function getSocialMedia(): Collection
    {
        return $this->socialMedia;
    }

    public function addSocialMedium(SocialMedia $socialMedium): static
    {
        if (!$this->socialMedia->contains($socialMedium)) {
            $this->socialMedia->add($socialMedium);
            $socialMedium->setWebsiteInfo($this);
        }

        return $this;
    }

    public function removeSocialMedium(SocialMedia $socialMedium): static
    {
        if ($this->socialMedia->removeElement($socialMedium)) {
            // set the owning side to null (unless already changed)
            if ($socialMedium->getWebsiteInfo() === $this) {
                $socialMedium->setWebsiteInfo(null);
            }
        }

        return $this;
    }

    public function getEmails(): ?string
    {
        return $this->emails;
    }

    public function setEmails(?string $emails): static
    {
        $this->emails = $emails;

        return $this;
    }
}
