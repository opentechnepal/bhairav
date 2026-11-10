<?php

namespace App\Models;

use App\Support\MediaUrl;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shop_id', 'category_id', 'name', 'brand', 'slug', 'description', 'short_description',
        'meta_title', 'meta_description',
        'price', 'cost_price', 'compare_price', 'stock_quantity', 'low_stock_threshold',
        'track_stock', 'sku', 'is_active', 'is_featured', 'weight', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'compare_price' => 'decimal:2',
            'weight' => 'decimal:2',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'track_stock' => 'boolean',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function variants(): HasMany
    {
        // chaperone() sets the inverse `product` relation on loaded variants,
        // so price/stock helpers stop lazy-loading the parent for every row.
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->chaperone();
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'product_tags');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function primaryImage(): ?ProductImage
    {
        if ($this->relationLoaded('images')) {
            return $this->images->firstWhere('is_primary', true)
                ?? $this->images->first();
        }

        return $this->images()->where('is_primary', true)->first()
            ?? $this->images()->first();
    }

    public function imageUrl(): ?string
    {
        $image = $this->primaryImage();

        return $image
            ? MediaUrl::fromPublicDisk($image->path)
            : asset('images/product-placeholder.svg');
    }

    public function hasImage(): bool
    {
        return $this->displayImageUrl() !== null;
    }

    /**
     * Real product media only. Generated seeder placeholders return null so the
     * storefront can render its designed crest empty state instead.
     */
    public function displayImageUrl(): ?string
    {
        $image = $this->primaryImage();

        if ($image === null || $this->isPlaceholderImagePath($image->path)) {
            return null;
        }

        return MediaUrl::fromPublicDisk($image->path);
    }

    protected function isPlaceholderImagePath(string $path): bool
    {
        return str_starts_with($path, 'products/') && str_ends_with($path, '.svg');
    }

    public function inStock(): bool
    {
        if (! $this->track_stock) {
            return true;
        }

        if ($this->hasActiveVariants()) {
            return $this->activeVariants()->contains(fn (ProductVariant $variant) => $variant->inStock());
        }

        return $this->stock_quantity > 0;
    }

    /** @return Collection<int, ProductVariant> */
    public function activeVariants(): Collection
    {
        if ($this->relationLoaded('variants')) {
            return $this->variants
                ->where('is_active', true)
                ->sortBy('sort_order')
                ->values();
        }

        return $this->variants()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function hasActiveVariants(): bool
    {
        if (isset($this->variants_count)) {
            return $this->variants_count > 0;
        }

        return $this->activeVariants()->isNotEmpty();
    }

    public function defaultPurchasableVariant(): ?ProductVariant
    {
        $variants = $this->activeVariants();

        if ($variants->isEmpty()) {
            return null;
        }

        return $variants->first(fn (ProductVariant $variant) => $variant->inStock())
            ?? $variants->first();
    }

    public function discountPercentage(): ?int
    {
        if ($this->compare_price === null || (float) $this->compare_price <= (float) $this->price) {
            return null;
        }

        return (int) round((($this->compare_price - $this->price) / $this->compare_price) * 100);
    }

    public function stockStatus(): string
    {
        if (! $this->track_stock) {
            return 'in_stock';
        }

        $qty = $this->stock_quantity;

        if ($qty <= 0) {
            return 'out_of_stock';
        }

        if ($qty <= $this->low_stock_threshold) {
            return 'low_stock';
        }

        return 'in_stock';
    }

    public function scopeOnSale(Builder $query): Builder
    {
        return $query
            ->whereNotNull('compare_price')
            ->whereColumn('compare_price', '>', 'price');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
