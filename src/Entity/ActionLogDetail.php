<?php

namespace App\Entity;

use App\Repository\ActionLogDetailRepository;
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
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;

#[ORM\Entity(repositoryClass: ActionLogDetailRepository::class)]
#[ApiResource(
    normalizationContext: ['groups' => ['actionLog:all']],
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
class ActionLogDetail
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(["actionLog:all"])]
    private string $columnName;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups(["actionLog:all"])]
    private mixed $oldValue;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups(["actionLog:all"])]
    private mixed $newValue;

    #[ORM\ManyToOne(inversedBy: 'actionLogDetail')]
    private ?ActionLog $actionLog = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getColumnName(): string
    {
        return $this->columnName;
    }

    public function setColumnName(string $columnName): self
    {
        $this->columnName = $columnName;
        return $this;
    }

    public function getOldValue(): mixed
    {
        return $this->oldValue;
    }

    public function setOldValue(mixed $oldValue): self
    {
        $this->oldValue = $oldValue;
        return $this;
    }

    public function getNewValue(): mixed
    {
        return $this->newValue;
    }

    public function setNewValue(mixed $newValue): self
    {
        $this->newValue = $newValue;
        return $this;
    }

    public function getActionLog(): ?ActionLog
    {
        return $this->actionLog;
    }

    public function setActionLog(?ActionLog $actionLog): static
    {
        $this->actionLog = $actionLog;

        return $this;
    }
}
