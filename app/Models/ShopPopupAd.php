<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

class ShopPopupAd extends Model
{
    protected $fillable = [
        'shop_id',
        'title',
        'image_path',
        'cta_label',
        'cta_url',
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

    public static function currentForShop(int $shopId): ?self
    {
        return static::query()
            ->where('shop_id', $shopId)
            ->activeNow()
            ->orderByDesc('sort_order')
            ->orderByDesc('id')
            ->first();
    }

    public static function currentForShopIfUnseen(int $shopId, ?Request $request = null): ?self
    {
        $ad = static::currentForShop($shopId);

        if ($ad === null) {
            return null;
        }

        $request ??= request();

        return static::wasSeenInRequest($request, $shopId, $ad->id) ? null : $ad;
    }

    public static function seenCookieName(int $shopId, int $adId): string
    {
        return "popup_ad_seen_{$shopId}_{$adId}";
    }

    /** @deprecated Legacy cookie name; still honored when reading. */
    public static function dismissCookieName(int $adId): string
    {
        return static::legacyDismissCookieName($adId);
    }

    public static function legacyDismissCookieName(int $adId): string
    {
        return "popup_ad_dismissed_{$adId}";
    }

    public static function seenCookieMaxAgeSeconds(): int
    {
        return static::seenCookieMaxAgeMinutes() * 60;
    }

    public static function seenCookieMaxAgeMinutes(): int
    {
        $days = max(1, (int) config('shop.popup_ad_seen_cooldown_days', 7));

        return $days * 24 * 60;
    }

    public static function wasSeenInRequest(Request $request, int $shopId, int $adId): bool
    {
        if ($request->hasCookie(static::seenCookieName($shopId, $adId))) {
            return true;
        }

        return $request->hasCookie(static::legacyDismissCookieName($adId));
    }

    public function makeSeenCookie(): Cookie
    {
        return cookie(
            static::seenCookieName($this->shop_id, $this->id),
            '1',
            static::seenCookieMaxAgeMinutes(),
            '/',
            null,
            false,
            false,
            false,
            'lax',
        );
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
        if (blank($this->cta_url)) {
            return route('products.index');
        }

        if (str_starts_with($this->cta_url, 'http://') || str_starts_with($this->cta_url, 'https://')) {
            return $this->cta_url;
        }

        return str_starts_with($this->cta_url, '/')
            ? url($this->cta_url)
            : url('/'.$this->cta_url);
    }
}
