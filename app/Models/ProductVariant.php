<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id', 'name', 'sku', 'price', 'price_modifier',
        'stock_quantity', 'weight_grams', 'is_active', 'is_default', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'price_modifier' => 'decimal:2',
            'stock_quantity' => 'integer',
            'weight_grams' => 'integer',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(
            ProductAttributeValue::class,
            'product_variant_attributes',
            'variant_id',
            'attribute_value_id',
        )->with('attribute');
    }

    public function finalPrice(): string
    {
        $base = (float) $this->product->price;
        $modifier = (float) $this->price_modifier;

        if ($this->price !== null) {
            return (string) $this->price;
        }

        return number_format($base + $modifier, 2, '.', '');
    }

    public function effectivePrice(): string
    {
        return $this->finalPrice();
    }

    public function inStock(): bool
    {
        if (! $this->product->track_stock) {
            return true;
        }

        return $this->stock_quantity > 0;
    }
}
