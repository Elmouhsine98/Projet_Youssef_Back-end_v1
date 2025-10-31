<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\ExistsFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Serializer\Filter\PropertyFilter;
use App\Attribute\Loggable;
use App\Repository\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use App\Controller\ProductController;
use App\Enum\ProductType;
use App\Filter\RecursiveDateFilter;
use App\Filter\RecursiveSearchFilter;
use DateTimeImmutable;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Serializer\Annotation\MaxDepth;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[Vich\Uploadable]
#[ApiFilter(RecursiveSearchFilter::class)]
#[ApiFilter(RecursiveDateFilter::class)]
#[ApiFilter(ExistsFilter::class, properties: ['promotions'])]
#[ApiFilter(
    PropertyFilter::class,
    arguments: [
        'parameterName' => 'prop'
    ]
)]
#[ApiFilter(
    OrderFilter::class,
    arguments: [
        'orderParameterName' => 'order'
    ]
)]
#[
    ApiResource(
        // order: ['id' => 'ASC'],
        paginationClientItemsPerPage: true,
        normalizationContext: ['groups' => ['product:all', 'product:details'], 'enable_max_depth' => true,],
        operations: [
            new GetCollection(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_ALL_PRODUCTS')",
                // securityMessage: 'You are not authorized to access this resource.',
            ),
            new Get(
                // security: "is_granted('ACCESS_ROUTE', 'SHOW_PRODUCT')",
                // securityMessage: 'You are not authorized to access this resource.',
            ),
            new Post(
                deserialize: false,
                controller: ProductController::class,
                security: "is_granted('ACCESS_ROUTE', 'ADD_PRODUCT')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Put(
                deserialize: false,
                controller: ProductController::class . '::__invokePUT',
                security: "is_granted('ACCESS_ROUTE', 'UPDATE_PRODUCT')",
                securityMessage: 'You are not authorized to access this resource.',
            ),
            new Put(
                deserialize: false,
                controller: ProductController::class . '::updateProductPositions',
                uriTemplate: "/products/position",
                security: "is_granted('ACCESS_ROUTE', 'UPDATE_PRODUCT')",
                securityMessage: 'You are not authorized to access this resource.',
                priority: 1,
            ),
            new Delete(
                security: "is_granted('ACCESS_ROUTE', 'DELETE_PRODUCT')",
                securityMessage: 'You are not authorized to access this resource.',
            )
        ]
    )
]
#[Loggable]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["promotion:all", "product:all", "wholesaleProduct:all", "bulkProduct:all", "pack:all", "review:all", "offlineOrder:all", "offlineOrderItem:all", "order:all", "quotation:all", "slider:all"])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'child')]
    private ?self $parent = null;

    #[ORM\OneToMany(mappedBy: 'parent', targetEntity: self::class, cascade: ["remove"], fetch: 'LAZY')]
    #[Groups(["product:all"])]
    #[MaxDepth(1)]
    private Collection $child;

    #[ORM\Column(length: 50, enumType: ProductType::class)]
    #[Groups(["product:all", "wholesaleProduct:all", "bulkProduct:all"])]
    private ?ProductType $type = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["product:all", "wholesaleProduct:all", "bulkProduct:all", "pack:all", "offlineOrder:all", "offlineOrderItem:all", "order:all", "quotation:all", "slider:all"])]
    private ?string $reference = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["product:all", "pack:all", "wholesaleProduct:all", "bulkProduct:all",  "offlineOrder:all", "offlineOrderItem:all",  "quotation:all", "order:all"])]
    private ?string $barcode = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["product:all", "offlineOrder:all", "offlineOrderItem:all", "order:all"])]
    private ?int $stock = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["product:all", "offlineOrder:all", "offlineOrderItem:all", "order:all"])]
    private ?bool $disponibilite = null;

    #[ORM\ManyToMany(targetEntity: Category::class, inversedBy: 'products')]
    #[Groups(["product:all", "offlineOrder:all", "offlineOrderItem:all", "order:all"])]
    #[MaxDepth(1)]
    private Collection $category;

    #[ORM\OneToMany(mappedBy: 'product', targetEntity: Reviews::class, cascade: ['remove'])]
    private Collection $reviews;

    #[ORM\OneToMany(mappedBy: 'product', targetEntity: OrderItem::class)]
    private Collection $orderItems;

    #[ORM\ManyToMany(targetEntity: Promotion::class, mappedBy: 'product')]
    #[MaxDepth(1)]
    private Collection $promotions;

    #[ORM\OneToMany(mappedBy: 'product', targetEntity: PackItem::class, cascade: ['remove'])]
    private Collection $packItems;

    #[ORM\OneToMany(mappedBy: 'product', targetEntity: OfflineOrderItem::class)]
    private Collection $offlineOrderItems;

    #[ORM\OneToMany(mappedBy: 'product', targetEntity: ProductTranslate::class)]
    #[Groups(["product:all", "quotation:all", "wholesaleProduct:all", "bulkProduct:all", "pack:all"])]
    #[ApiProperty(readableLink: true)]
    #[MaxDepth(1)]
    private Collection $productTranslates;

    #[ORM\OneToMany(mappedBy: 'product', targetEntity: ProductPrice::class)]
    #[Groups(["product:all"])]
    #[MaxDepth(1)]
    private Collection $productPrice;

    #[ORM\OneToMany(mappedBy: 'product', targetEntity: ProductAttribute::class, cascade: ['persist', 'remove'])]
    #[ApiProperty(readableLink: true)]
    #[Groups(["product:all",  "order:all", "offlineOrder:all", "offlineOrderItem:all"])]
    #[MaxDepth(1)]
    private Collection $productAttributes;

    #[ORM\Column(nullable: true)]
    #[Groups(["product:all"])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["product:all"])]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(["product:all", "pack:all", "offlineOrder:all", "offlineOrderItem:all", "order:all", "quotation:all", "slider:all"])]
    private ?string $fullTitle = null;

    #[ORM\Column]
    #[Groups(["product:all", "pack:all", "offlineOrder:all", "offlineOrderItem:all", "order:all", "slider:all"])]
    private ?bool $isPopular = null;

    #[ORM\Column(nullable: true)]
    #[Groups(["product:all"])]
    private ?int $position = null;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'similars')]
    #[Groups(["product:all"])]
    private ?self $similar = null;

    #[ORM\OneToMany(mappedBy: 'similar', targetEntity: self::class)]
    private Collection $similars;

    #[ORM\OneToMany(mappedBy: 'product', targetEntity: QuotationItem::class)]
    private Collection $quotationItems;

    #[ORM\ManyToMany(targetEntity: ExcludedIngredient::class, mappedBy: 'product')]
    #[Groups(["product:all"])]
    #[MaxDepth(1)]
    private Collection $excludedIngredients;

    #[ORM\OneToMany(mappedBy: 'product', targetEntity: WholesaleProduct::class)]
    private Collection $wholesaleProducts;

    #[ORM\OneToMany(mappedBy: 'product', targetEntity: BulkProduct::class)]
    private Collection $bulkProducts;

    public function __construct()
    {
        $this->category = new ArrayCollection();
        $this->reviews = new ArrayCollection();
        $this->orderItems = new ArrayCollection();
        $this->promotions = new ArrayCollection();
        $this->packItems = new ArrayCollection();
        $this->offlineOrderItems = new ArrayCollection();
        $this->productTranslates = new ArrayCollection();
        $this->createdAt = new DateTimeImmutable();
        $this->productPrice = new ArrayCollection();
        $this->productAttributes = new ArrayCollection();
        $this->child = new ArrayCollection();
        $this->isPopular = false;
        $this->similars = new ArrayCollection();
        $this->quotationItems = new ArrayCollection();
        $this->excludedIngredients = new ArrayCollection();
        $this->wholesaleProducts = new ArrayCollection();
        $this->bulkProducts = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(?string $reference): self
    {
        $this->reference = $reference;

        return $this;
    }

    public function getStock(): ?int
    {
        return $this->stock;
    }

    public function setStock(?int $stock): self
    {
        $this->stock = $stock;

        return $this;
    }

    public function getDisponibilite(): ?bool
    {
        return $this->disponibilite;
    }

    public function setDisponibilite(?bool $disponibilite): self
    {
        $this->disponibilite = $disponibilite;

        return $this;
    }

    /**
     * @return Collection<int, Category>
     */
    public function getCategory(): Collection
    {
        return $this->category;
    }

    public function addCategory(Category $category): self
    {
        if (!$this->category->contains($category)) {
            $this->category->add($category);
        }

        return $this;
    }

    public function removeCategory(Category $category): self
    {
        $this->category->removeElement($category);

        return $this;
    }

    /**
     * @return Collection<int, Reviews>
     */
    public function getReviews(): Collection
    {
        return $this->reviews;
    }

    public function addReview(Reviews $review): self
    {
        if (!$this->reviews->contains($review)) {
            $this->reviews->add($review);
            $review->setProduct($this);
        }

        return $this;
    }

    public function removeReview(Reviews $review): self
    {
        if ($this->reviews->removeElement($review)) {
            // set the owning side to null (unless already changed)
            if ($review->getProduct() === $this) {
                $review->setProduct(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, OrderItem>
     */
    public function getOrderItems(): Collection
    {
        return $this->orderItems;
    }

    public function addOrderItem(OrderItem $orderItem): self
    {
        if (!$this->orderItems->contains($orderItem)) {
            $this->orderItems->add($orderItem);
            $orderItem->setProduct($this);
        }

        return $this;
    }

    public function removeOrderItem(OrderItem $orderItem): self
    {
        if ($this->orderItems->removeElement($orderItem)) {
            // set the owning side to null (unless already changed)
            if ($orderItem->getProduct() === $this) {
                $orderItem->setProduct(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Promotion>
     */
    public function getPromotions(): Collection
    {
        return $this->promotions;
    }

    public function addPromotion(Promotion $promotion): self
    {
        if (!$this->promotions->contains($promotion)) {
            $this->promotions->add($promotion);
            $promotion->addProduct($this);
        }

        return $this;
    }

    public function removePromotion(Promotion $promotion): self
    {
        if ($this->promotions->removeElement($promotion)) {
            $promotion->removeProduct($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, PackItem>
     */
    public function getPackItems(): Collection
    {
        return $this->packItems;
    }

    public function addPackItem(PackItem $packItem): self
    {
        if (!$this->packItems->contains($packItem)) {
            $this->packItems->add($packItem);
            $packItem->setProduct($this);
        }

        return $this;
    }

    public function removePackItem(PackItem $packItem): self
    {
        if ($this->packItems->removeElement($packItem)) {
            // set the owning side to null (unless already changed)
            if ($packItem->getProduct() === $this) {
                $packItem->setProduct(null);
            }
        }

        return $this;
    }

    public function getBarcode(): ?string
    {
        return $this->barcode;
    }

    public function setBarcode(?string $barcode): self
    {
        $this->barcode = $barcode;

        return $this;
    }

    /**
     * @return Collection<int, OfflineOrderItem>
     */
    public function getOfflineOrderItems(): Collection
    {
        return $this->offlineOrderItems;
    }

    public function addOfflineOrderItem(OfflineOrderItem $offlineOrderItem): self
    {
        if (!$this->offlineOrderItems->contains($offlineOrderItem)) {
            $this->offlineOrderItems->add($offlineOrderItem);
            $offlineOrderItem->setProduct($this);
        }

        return $this;
    }

    public function removeOfflineOrderItem(OfflineOrderItem $offlineOrderItem): self
    {
        if ($this->offlineOrderItems->removeElement($offlineOrderItem)) {
            // set the owning side to null (unless already changed)
            if ($offlineOrderItem->getProduct() === $this) {
                $offlineOrderItem->setProduct(null);
            }
        }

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
     * @return Collection<int, ProductTranslate>
     */
    public function getProductTranslates(): Collection
    {
        return $this->productTranslates;
    }

    public function addProductTranslates(ProductTranslate $productTranslate): self
    {
        if (!$this->productTranslates->contains($productTranslate)) {
            $this->productTranslates->add($productTranslate);
            $productTranslate->setProduct($this);
        }

        return $this;
    }

    public function removeProductTranslates(ProductTranslate $productTranslate): self
    {
        if ($this->productTranslates->removeElement($productTranslate)) {
            // set the owning side to null (unless already changed)
            if ($productTranslate->getProduct() === $this) {
                $productTranslate->setProduct(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ProductPrice>
     */
    public function getProductPrice(): Collection
    {
        return $this->productPrice;
    }

    public function addProductPrice(ProductPrice $productPrice): static
    {
        if (!$this->productPrice->contains($productPrice)) {
            $this->productPrice->add($productPrice);
            $productPrice->setProduct($this);
        }

        return $this;
    }

    public function removeProductPrice(ProductPrice $productPrice): static
    {
        if ($this->productPrice->removeElement($productPrice)) {
            // set the owning side to null (unless already changed)
            if ($productPrice->getProduct() === $this) {
                $productPrice->setProduct(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ProductAttribute>
     */
    public function getproductAttributes(): Collection
    {
        return $this->productAttributes;
    }

    public function addProductAttribute(ProductAttribute $productAttributes): static
    {
        if (!$this->productAttributes->contains($productAttributes)) {
            $this->productAttributes->add($productAttributes);
            $productAttributes->setProduct($this);
        }

        return $this;
    }

    public function removeProductAttribute(ProductAttribute $productAttributes): static
    {
        if ($this->productAttributes->removeElement($productAttributes)) {
            // set the owning side to null (unless already changed)
            if ($productAttributes->getProduct() === $this) {
                $productAttributes->setProduct(null);
            }
        }

        return $this;
    }

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function setParent(?self $parent): self
    {
        $this->parent = $parent;

        return $this;
    }

    /**
     * @return Collection<int, self>
     */
    public function getChild(): Collection
    {
        return $this->child;
    }

    public function addChild(self $child): self
    {
        if (!$this->child->contains($child)) {
            $this->child->add($child);
            $child->setParent($this);
        }

        return $this;
    }

    public function removeChild(self $child): self
    {
        if ($this->child->removeElement($child)) {
            // set the owning side to null (unless already changed)
            if ($child->getParent() === $this) {
                $child->setParent(null);
            }
        }

        return $this;
    }

    public function getType(): ?ProductType
    {
        return $this->type;
    }

    public function setType(?ProductType $type): self
    {
        $this->type = $type;

        return $this;
    }


    // public function getFullLabel($languageId = null, $languageCode = null): string
    // {
    //     $labels = [];
    //     $products = [];

    //     $currentProduct = $this;
    //     while ($currentProduct !== null) {
    //         $products[] = $currentProduct;
    //         $currentProduct = $currentProduct->getParent();
    //     }

    //     // Reverse to start from the root parent
    //     $products = array_reverse($products);

    //     foreach ($products as $product) {
    //         $title = $product->getTitle($languageId, $languageCode);
    //         if ($title) {
    //             $labels[] = $title;
    //         }
    //     }

    //     return implode(' ', $labels);
    // }

    public function getTitle($languageId = null, $languageCode = null): ?string
    {
        foreach ($this->productTranslates as $translate) {
            $language = $translate->getLanguage();
            if ($languageId && $language->getId() === (int)$languageId) {
                return $translate->getTitle();
            } elseif ($languageCode && $language->getCode() === $languageCode) {
                return $translate->getTitle();
            }
        }

        // Fallback to 'en'
        foreach ($this->productTranslates as $translate) {
            if ($translate->getLanguage()->getCode() === 'en') {
                return $translate->getTitle();
            }
        }

        return null;
    }

    public function getChildById($id): ?self
    {
        foreach ($this->child as $child) {
            if ($child->getId() == $id) {
                return $child;
            }
        }

        return null;
    }

    public function getConcatenatedLabel(): string
    {
        $labels = [];

        // Start from the current product
        $currentProduct = $this;

        // Traverse up the parent chain
        while ($currentProduct !== null) {
            // Skip the top-level parent (parent = null and stock = null)
            if (!($currentProduct->getParent() === null && $currentProduct->getStock() === null)) {
                // Get the title from ProductTranslate
                $translate = $currentProduct->getProductTranslates()->first(); // Adjust as per your logic
                if ($translate) {
                    $labels[] = $translate->getTitle();
                }
            }
            $currentProduct = $currentProduct->getParent();
        }

        // Reverse the labels to have the correct order
        $labels = array_reverse($labels);

        return implode(' ', $labels);
    }


    public function getProduitsFinaux(): Collection
    {
        $produitsFinaux = new ArrayCollection();

        if ($this->type === 'produit' && $this->stock !== null) {
            $produitsFinaux->add($this);
        } else {
            foreach ($this->child as $child) {
                $produitsFinaux = new ArrayCollection(array_merge(
                    $produitsFinaux->toArray(),
                    $child->getProduitsFinaux()->toArray()
                ));
            }
        }

        return $produitsFinaux;
    }

    public function getFullTitle(): ?string
    {
        return $this->fullTitle;
    }

    public function setFullTitle(?string $fullTitle): static
    {
        $this->fullTitle = $fullTitle;

        return $this;
    }

    public function isIsPopular(): ?bool
    {
        return $this->isPopular;
    }

    public function setIsPopular(bool $isPopular): static
    {
        $this->isPopular = $isPopular;

        return $this;
    }

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(?int $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function getSimilar(): ?self
    {
        return $this->similar;
    }

    public function setSimilar(?self $similar): static
    {
        $this->similar = $similar;

        return $this;
    }

    /**
     * @return Collection<int, self>
     */
    public function getSimilars(): Collection
    {
        return $this->similars;
    }

    public function addSimilar(self $similar): static
    {
        if (!$this->similars->contains($similar)) {
            $this->similars->add($similar);
            $similar->setSimilar($this);
        }

        return $this;
    }

    public function removeSimilar(self $similar): static
    {
        if ($this->similars->removeElement($similar)) {
            // set the owning side to null (unless already changed)
            if ($similar->getSimilar() === $this) {
                $similar->setSimilar(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, QuotationItem>
     */
    public function getQuotationItems(): Collection
    {
        return $this->quotationItems;
    }

    public function addQuotationItem(QuotationItem $quotationItem): static
    {
        if (!$this->quotationItems->contains($quotationItem)) {
            $this->quotationItems->add($quotationItem);
            $quotationItem->setProduct($this);
        }

        return $this;
    }

    public function removeQuotationItem(QuotationItem $quotationItem): static
    {
        if ($this->quotationItems->removeElement($quotationItem)) {
            // set the owning side to null (unless already changed)
            if ($quotationItem->getProduct() === $this) {
                $quotationItem->setProduct(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ExcludedIngredient>
     */
    public function getExcludedIngredients(): Collection
    {
        return $this->excludedIngredients;
    }

    public function addExcludedIngredient(ExcludedIngredient $excludedIngredient): static
    {
        if (!$this->excludedIngredients->contains($excludedIngredient)) {
            $this->excludedIngredients->add($excludedIngredient);
            $excludedIngredient->addProduct($this);
        }

        return $this;
    }

    public function removeExcludedIngredient(ExcludedIngredient $excludedIngredient): static
    {
        if ($this->excludedIngredients->removeElement($excludedIngredient)) {
            $excludedIngredient->removeProduct($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, WholesaleProduct>
     */
    public function getWholesaleProducts(): Collection
    {
        return $this->wholesaleProducts;
    }

    public function addWholesaleProduct(WholesaleProduct $wholesaleProduct): static
    {
        if (!$this->wholesaleProducts->contains($wholesaleProduct)) {
            $this->wholesaleProducts->add($wholesaleProduct);
            $wholesaleProduct->setProduct($this);
        }

        return $this;
    }

    public function removeWholesaleProduct(WholesaleProduct $wholesaleProduct): static
    {
        if ($this->wholesaleProducts->removeElement($wholesaleProduct)) {
            // set the owning side to null (unless already changed)
            if ($wholesaleProduct->getProduct() === $this) {
                $wholesaleProduct->setProduct(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, BulkProduct>
     */
    public function getBulkProducts(): Collection
    {
        return $this->bulkProducts;
    }

    public function addBulkProduct(BulkProduct $bulkProduct): static
    {
        if (!$this->bulkProducts->contains($bulkProduct)) {
            $this->bulkProducts->add($bulkProduct);
            $bulkProduct->setProduct($this);
        }

        return $this;
    }

    public function removeBulkProduct(BulkProduct $bulkProduct): static
    {
        if ($this->bulkProducts->removeElement($bulkProduct)) {
            // set the owning side to null (unless already changed)
            if ($bulkProduct->getProduct() === $this) {
                $bulkProduct->setProduct(null);
            }
        }

        return $this;
    }
}
