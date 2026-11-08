<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'variant_id', 'product_name', 'variant_name',
        'variant_label', 'sku', 'quantity', 'unit_price', 'subtotal', 'line_total',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function lineTotal(): float
    {
        return (float) ($this->subtotal ?? $this->line_total);
    }

    public function displayName(): string
    {
        $name = $this->product_name;
        $variant = $this->variant_label ?? $this->variant_name;

        if (filled($variant)) {
            $name .= ' — '.$variant;
        }

        if ((int) $this->quantity > 1) {
            $name .= ' × '.(int) $this->quantity;
        }

        return $name;
    }
}
