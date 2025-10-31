<?php

namespace App\Entity;

use App\Enum\OlivraisonStatus;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\MappedSuperclass]
abstract class OlivraisonData
{
    #[ORM\Column(length: 255)]
    #[Groups(["order:all", "order:write", "offlineOrder:all", "offlineorder:write"])]
    private ?string $trackingId = null;

    #[ORM\Column(enumType: OlivraisonStatus::class)]
    #[Groups(["order:all", "order:write", "offlineOrder:all", "offlineorder:write"])]
    private OlivraisonStatus $status;

    #[ORM\Column]
    #[Groups(["order:all", "order:write", "offlineOrder:all", "offlineorder:write"])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["order:all", "order:write", "offlineOrder:all", "offlineorder:write"])]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
    }

    public function getTrackingId(): ?string
    {
        return $this->trackingId;
    }

    public function setTrackingId(string $trackingId): static
    {
        $this->trackingId = $trackingId;

        return $this;
    }

    public function getStatus(): ?OlivraisonStatus
    {
        return $this->status;
    }

    public function setStatus(OlivraisonStatus $status): static
    {
        $this->status = $status;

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
}
