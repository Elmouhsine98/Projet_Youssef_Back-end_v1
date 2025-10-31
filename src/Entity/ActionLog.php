<?php

namespace App\Entity;

use App\Repository\ActionLogRepository;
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
use Symfony\Component\Serializer\Annotation\Groups;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Serializer\Filter\PropertyFilter;
use App\Enum\ActionType;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use DateTimeImmutable;

#[ORM\Entity(repositoryClass: ActionLogRepository::class)]
#[ApiResource(
    normalizationContext: [
        'groups' => ['actionLog:all'],
        'jsonld_embed_context' => true
    ],

    paginationClientItemsPerPage: true,
    operations: [
        new GetCollection(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_REVIEWS')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Get(
            // security: "is_granted('ACCESS_ROUTE', 'SHOW_REVIEW')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Post(
            // security: "is_granted('ACCESS_ROUTE', 'ADD_REVIEW')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Put(
            // security: "is_granted('ACCESS_ROUTE', 'UPDATE_REVIEW')",
            // securityMessage: 'You are not authorized to access this resource.',
        ),
        new Delete(
            // security: "is_granted('ACCESS_ROUTE', 'DELETE_REVIEW')",
            // securityMessage: 'You are not authorized to access this resource.',
        )
    ]
)]
#[ApiFilter(OrderFilter::class, arguments: ['orderParameterName' => 'order'])]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiFilter(
    PropertyFilter::class,
    arguments: [
        'parameterName' => 'prop'
    ]
)]
class ActionLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, enumType: ActionType::class)]
    #[Groups(["user:all", "actionLog:all"])]
    private ?ActionType $action = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(["user:all", "actionLog:all"])]
    private ?string $description = null;

    #[ORM\Column(length: 255)]
    private ?string $target = null;

    #[ORM\Column]
    #[Groups(["user:all", "actionLog:all"])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["user:all", "actionLog:all"])]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["user:all", "actionLog:all"])]
    private ?\DateTimeImmutable $deletedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[Groups(["actionLog:all"])]
    private ?User $user = null;

    /**
     * @var Collection<int, ActionLogDetail>
     */
    #[ORM\OneToMany(mappedBy: 'actionLog', targetEntity: ActionLogDetail::class, cascade: ['persist', 'remove'])]
    #[Groups(["actionLog:all"])]
    private Collection $actionLogDetail;


    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
        $this->actionLogDetail = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAction(): ?ActionType
    {
        return $this->action;
    }

    public function setAction(ActionType $action): static
    {
        $this->action = $action;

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

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(?\DateTimeImmutable $deletedAt): static
    {
        $this->deletedAt = $deletedAt;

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

    public function getTarget(): ?string
    {
        return $this->target;
    }

    public function setTarget(string $target): static
    {
        $this->target = $target;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    /**
     * @return Collection<int, ActionLogDetail>
     */
    public function getActionLogDetail(): Collection
    {
        return $this->actionLogDetail;
    }

    public function addActionLogDetail(ActionLogDetail $actionLogDetail): static
    {
        if (!$this->actionLogDetail->contains($actionLogDetail)) {
            $this->actionLogDetail->add($actionLogDetail);
            $actionLogDetail->setActionLog($this);
        }

        return $this;
    }

    public function removeActionLogDetail(ActionLogDetail $actionLogDetail): static
    {
        if ($this->actionLogDetail->removeElement($actionLogDetail)) {
            // set the owning side to null (unless already changed)
            if ($actionLogDetail->getActionLog() === $this) {
                $actionLogDetail->setActionLog(null);
            }
        }

        return $this;
    }
}
