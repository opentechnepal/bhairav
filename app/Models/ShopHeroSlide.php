<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopHeroSlide extends Model
{
    protected $fillable = [
        'shop_id',
        'title',
        'eyebrow',
        'headline',
        'subtitle',
        'image_path',
        'cta_label',
        'cta_url',
        'secondary_cta_label',
        'secondary_cta_url',
        'starts_at',
        'ends_at',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function scopeActiveNow(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where(function (Builder $q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    /** @return Collection<int, self> */
    public static function activeForShop(int $shopId): Collection
    {
        return static::query()
            ->where('shop_id', $shopId)
            ->activeNow()
            ->orderByDesc('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function scheduleStatus(): string
    {
        $now = now();

        if ($this->starts_at && $this->starts_at->isAfter($now)) {
            return 'scheduled';
        }

        if ($this->ends_at && $this->ends_at->isBefore($now)) {
            return 'expired';
        }

        return 'active';
    }

    public function imageUrl(): string
    {
        return asset('storage/'.$this->image_path);
    }

    public function ctaHref(): string
    {
        return self::resolveHref($this->cta_url, route('products.index'));
    }

    public function secondaryCtaHref(): ?string
    {
        if (blank($this->secondary_cta_label)) {
            return null;
        }

        return self::resolveHref($this->secondary_cta_url, route('products.index'));
    }

    private static function resolveHref(?string $url, string $default): string
    {
        if (blank($url)) {
            return $default;
        }

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return str_starts_with($url, '/')
            ? url($url)
            : url('/'.$url);
    }
}
