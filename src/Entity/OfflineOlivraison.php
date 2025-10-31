<?php

namespace App\Entity;

use App\Repository\OfflineOlivraisonRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: OfflineOlivraisonRepository::class)]
class OfflineOlivraison extends OlivraisonData
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["offlineOrder:all", "offlineorder:write"])]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'offlineOlivraison', cascade: ['persist', 'remove'])]
    private ?OfflineOrder $offlineOrder = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOfflineOrder(): ?OfflineOrder
    {
        return $this->offlineOrder;
    }

    public function setOfflineOrder(?OfflineOrder $offlineOrder): static
    {
        $this->offlineOrder = $offlineOrder;

        return $this;
    }
}
