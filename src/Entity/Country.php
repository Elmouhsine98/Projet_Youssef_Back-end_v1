<?php

namespace App\Entity;

use App\Repository\CountryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use DateTimeImmutable;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: CountryRepository::class)]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[
    ApiResource(
        paginationClientItemsPerPage: true,
        normalizationContext: ['groups' => ['country:all']],
        operations: [
            new GetCollection(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_COUNTRIES')",
                // securityMessage: 'You are not authorized to access this resource.',
            ),
            new Get(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_COUNTRY')",
                // securityMessage: 'You are not authorized to access this resource.',
            ),
            new Post(
                security: "is_granted('ACCESS_ROUTE', 'ADD_COUNTRY')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Put(
                security: "is_granted('ACCESS_ROUTE', 'UPDATE_COUNTRY')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Delete(
                security: "is_granted('ACCESS_ROUTE', 'DELETE_COUNTRY')",
                securityMessage: 'You are not authorized to access this resource.',
            )
        ]
    )
]
class Country
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["country:all", "productTranslate:all", "wholesaleProduct:all", "bulkProduct:all", "product:all", "pack:all", "promotion:all", "promoCode:all", "order:all", "user:all"])]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["country:all", "productTranslate:all", "wholesaleProduct:all", "bulkProduct:all", "product:all", "pack:all", "promotion:all", "promoCode:all", "order:all", "user:all"])]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["country:all", "productTranslate:all", "wholesaleProduct:all", "bulkProduct:all", "product:all", "pack:all", "promotion:all", "promoCode:all", "order:all", "user:all"])]
    private ?string $code = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @var Collection<int, ProductPrice>
     */
    #[ORM\OneToMany(mappedBy: 'country', targetEntity: ProductPrice::class)]
    private Collection $productPrices;

    /**
     * @var Collection<int, PackPrice>
     */
    #[ORM\OneToMany(mappedBy: 'country', targetEntity: PackPrice::class)]
    private Collection $packPrices;

    #[ORM\Column(length: 255)]
    #[Groups(["country:all", "productTranslate:all", "product:all", "pack:all", "promotion:all", "promoCode:all", "order:all", "user:all"])]
    private ?string $currency = null;

    #[ORM\OneToMany(mappedBy: 'country', targetEntity: Promotion::class)]
    private Collection $promotions;

    #[ORM\OneToMany(mappedBy: 'country', targetEntity: PromoCode::class)]
    private Collection $promoCodes;

    #[ORM\OneToMany(mappedBy: 'country', targetEntity: User::class)]
    private Collection $users;

    #[ORM\OneToMany(mappedBy: 'country', targetEntity: WholesalePrice::class)]
    private Collection $wholesalePrices;

    #[ORM\OneToMany(mappedBy: 'country', targetEntity: BulkPrice::class)]
    private Collection $bulkPrices;


    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
        $this->productPrices = new ArrayCollection();
        $this->packPrices = new ArrayCollection();
        $this->promotions = new ArrayCollection();
        $this->promoCodes = new ArrayCollection();
        $this->users = new ArrayCollection();
        $this->wholesalePrices = new ArrayCollection();
        $this->bulkPrices = new ArrayCollection();
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(?string $code): self
    {
        $this->code = $code;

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
     * @return Collection<int, ProductPrice>
     */
    public function getProductPrices(): Collection
    {
        return $this->productPrices;
    }

    public function addProductPrice(ProductPrice $productPrice): static
    {
        if (!$this->productPrices->contains($productPrice)) {
            $this->productPrices->add($productPrice);
            $productPrice->setCountry($this);
        }

        return $this;
    }

    public function removeProductPrice(ProductPrice $productPrice): static
    {
        if ($this->productPrices->removeElement($productPrice)) {
            // set the owning side to null (unless already changed)
            if ($productPrice->getCountry() === $this) {
                $productPrice->setCountry(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, PackPrice>
     */
    public function getPackPrices(): Collection
    {
        return $this->packPrices;
    }

    public function addPackPrice(PackPrice $packPrice): static
    {
        if (!$this->packPrices->contains($packPrice)) {
            $this->packPrices->add($packPrice);
            $packPrice->setCountry($this);
        }

        return $this;
    }

    public function removePackPrice(PackPrice $packPrice): static
    {
        if ($this->packPrices->removeElement($packPrice)) {
            // set the owning side to null (unless already changed)
            if ($packPrice->getCountry() === $this) {
                $packPrice->setCountry(null);
            }
        }

        return $this;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): static
    {
        $this->currency = $currency;

        return $this;
    }

    /**
     * @return Collection<int, Promotion>
     */
    public function getPromotions(): Collection
    {
        return $this->promotions;
    }

    public function addPromotion(Promotion $promotion): static
    {
        if (!$this->promotions->contains($promotion)) {
            $this->promotions->add($promotion);
            $promotion->setCountry($this);
        }

        return $this;
    }

    public function removePromotion(Promotion $promotion): static
    {
        if ($this->promotions->removeElement($promotion)) {
            // set the owning side to null (unless already changed)
            if ($promotion->getCountry() === $this) {
                $promotion->setCountry(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, PromoCode>
     */
    public function getPromoCodes(): Collection
    {
        return $this->promoCodes;
    }

    public function addPromoCode(PromoCode $promoCode): static
    {
        if (!$this->promoCodes->contains($promoCode)) {
            $this->promoCodes->add($promoCode);
            $promoCode->setCountry($this);
        }

        return $this;
    }

    public function removePromoCode(PromoCode $promoCode): static
    {
        if ($this->promoCodes->removeElement($promoCode)) {
            // set the owning side to null (unless already changed)
            if ($promoCode->getCountry() === $this) {
                $promoCode->setCountry(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, User>
     */
    public function getUsers(): Collection
    {
        return $this->users;
    }

    public function addUser(User $user): static
    {
        if (!$this->users->contains($user)) {
            $this->users->add($user);
            $user->setCountry($this);
        }

        return $this;
    }

    public function removeUser(User $user): static
    {
        if ($this->users->removeElement($user)) {
            // set the owning side to null (unless already changed)
            if ($user->getCountry() === $this) {
                $user->setCountry(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, WholesalePrice>
     */
    public function getWholesalePrices(): Collection
    {
        return $this->wholesalePrices;
    }

    public function addWholesalePrice(WholesalePrice $wholesalePrice): static
    {
        if (!$this->wholesalePrices->contains($wholesalePrice)) {
            $this->wholesalePrices->add($wholesalePrice);
            $wholesalePrice->setCountry($this);
        }

        return $this;
    }

    public function removeWholesalePrice(WholesalePrice $wholesalePrice): static
    {
        if ($this->wholesalePrices->removeElement($wholesalePrice)) {
            // set the owning side to null (unless already changed)
            if ($wholesalePrice->getCountry() === $this) {
                $wholesalePrice->setCountry(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, BulkPrice>
     */
    public function getBulkPrices(): Collection
    {
        return $this->bulkPrices;
    }

    public function addBulkPrice(BulkPrice $bulkPrice): static
    {
        if (!$this->bulkPrices->contains($bulkPrice)) {
            $this->bulkPrices->add($bulkPrice);
            $bulkPrice->setCountry($this);
        }

        return $this;
    }

    public function removeBulkPrice(BulkPrice $bulkPrice): static
    {
        if ($this->bulkPrices->removeElement($bulkPrice)) {
            // set the owning side to null (unless already changed)
            if ($bulkPrice->getCountry() === $this) {
                $bulkPrice->setCountry(null);
            }
        }

        return $this;
    }
}
