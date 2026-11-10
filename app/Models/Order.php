<?php

namespace App\Models;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'shop_id', 'user_id', 'coupon_id', 'order_number', 'status',
        'payment_status', 'payment_method', 'payment_reference', 'payment_gateway',
        'customer_name', 'customer_email', 'customer_phone',
        'shipping_province', 'shipping_district', 'shipping_municipality',
        'shipping_ward', 'shipping_street',
        'shipping_address', 'billing_address',
        'subtotal', 'discount_amount', 'shipping_amount', 'tax_amount', 'total',
        'tracking_number', 'notes', 'admin_notes',
        'shipped_at', 'delivered_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => OrderPaymentStatus::class,
            'shipping_address' => 'array',
            'billing_address' => 'array',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'shipping_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'user_id' => 'integer',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->uuid ??= (string) Str::uuid();
        });
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderByDesc('created_at');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === OrderPaymentStatus::Paid;
    }

    public function isCod(): bool
    {
        return in_array($this->payment_method ?? $this->payment_gateway, ['cod', 'cash_on_delivery'], true);
    }

    public function isManualPayment(): bool
    {
        return in_array($this->payment_method ?? $this->payment_gateway, ['manual', 'bank_transfer'], true);
    }

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function resolveRouteBinding($value, $field = null)
    {
        $field ??= $this->getRouteKeyName();

        return $this->newQuery()
            ->where($field, $value)
            ->orWhere('uuid', $value)
            ->firstOrFail();
    }

    public function belongsToUser(?User $user): bool
    {
        return $user !== null
            && $this->user_id !== null
            && (int) $this->user_id === (int) $user->id;
    }

    public function canBeCancelledByCustomer(): bool
    {
        return in_array($this->status, [OrderStatus::Pending, OrderStatus::Confirmed], true);
    }

    public function hasFailedPayment(): bool
    {
        if ($this->payment_status === OrderPaymentStatus::Failed) {
            return true;
        }

        return $this->relationLoaded('payment')
            ? $this->payment?->status === PaymentStatus::Failed
            : $this->payment()->where('status', PaymentStatus::Failed)->exists();
    }

    public function canPayOnline(): bool
    {
        if ($this->isPaid() || $this->isCod() || $this->isManualPayment()) {
            return false;
        }

        if (! in_array($this->status, [OrderStatus::Pending, OrderStatus::Confirmed], true)) {
            return false;
        }

        return in_array($this->payment_status, [OrderPaymentStatus::Pending, OrderPaymentStatus::Failed], true)
            || $this->hasFailedPayment();
    }

    public function canViewPaymentInstructions(): bool
    {
        return $this->isManualPayment()
            && $this->payment_status === OrderPaymentStatus::Pending
            && in_array($this->status, [OrderStatus::Pending, OrderStatus::Confirmed], true);
    }

    public function itemsSummary(int $visibleCount = 2): string
    {
        $this->loadMissing('items');

        if ($this->items->isEmpty()) {
            return 'Order '.$this->order_number;
        }

        $labels = $this->items
            ->take($visibleCount)
            ->map(fn (OrderItem $item) => $item->displayName())
            ->all();

        $remaining = $this->items->count() - count($labels);

        if (count($labels) === 1) {
            return $labels[0];
        }

        if (count($labels) === 2 && $remaining === 0) {
            return $labels[0].' & '.$labels[1];
        }

        if ($remaining > 0) {
            $others = $remaining === 1 ? '1 more item' : $remaining.' more items';

            return $labels[0].' & '.$others;
        }

        return implode(', ', $labels);
    }

    public function firstItemImageUrl(): ?string
    {
        $this->loadMissing('items.product.images');

        $product = $this->items->first()?->product;

        return $product?->displayImageUrl();
    }

    public function shippingCost(): float
    {
        return (float) $this->shipping_amount;
    }

    public function formatShippingAddress(): string
    {
        $snapshot = $this->shipping_address;

        if (is_array($snapshot) && $snapshot !== []) {
            $name = trim($snapshot['name'] ?? trim(($snapshot['first_name'] ?? '').' '.($snapshot['last_name'] ?? '')));
            $street = $snapshot['address_line_1'] ?? $snapshot['street'] ?? null;
            $ward = filled($snapshot['ward'] ?? null) ? 'Ward '.$snapshot['ward'] : null;
            $locality = collect([
                $snapshot['city'] ?? $snapshot['municipality'] ?? null,
                $snapshot['district'] ?? null,
                $snapshot['state'] ?? $snapshot['province'] ?? null,
            ])->filter()->unique()->implode(', ');
            $phone = $snapshot['phone'] ?? $this->customer_phone;

            return collect([
                filled($name) ? $name : null,
                $street,
                $ward,
                filled($locality) ? $locality : null,
                filled($phone) ? 'Phone: '.$phone : null,
            ])->filter()->implode("\n");
        }

        $locality = collect([
            $this->shipping_municipality,
            $this->shipping_district,
            $this->shipping_province,
        ])->filter()->unique()->implode(', ');

        return collect([
            $this->customer_name,
            $this->shipping_street,
            filled($this->shipping_ward) ? 'Ward '.$this->shipping_ward : null,
            filled($locality) ? $locality : null,
            filled($this->customer_phone) ? 'Phone: '.$this->customer_phone : null,
        ])->filter()->implode("\n");
    }
}
