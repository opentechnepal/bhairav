<?php

namespace App\Models;

use App\Enums\ShopStoreMode;
use App\Support\MediaUrl;
use App\Support\ShopSocialLinks;
use Database\Factories\ShopFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Shop extends Model
{
    /** @use HasFactory<ShopFactory> */
    use HasFactory;

    protected $fillable = [
        'slug', 'name', 'tagline', 'meta_description', 'domain', 'is_active',
        'store_mode', 'show_prices', 'inquiry_whatsapp',
        'logo_path', 'favicon_path', 'hero_image_path',
        'primary_color', 'secondary_color', 'accent_color',
        'font_family', 'theme_key', 'footer_text', 'social_links',
        'support_email', 'support_phone', 'shipping_flat_rate',
        'esewa_enabled', 'khalti_enabled', 'imepay_enabled', 'cod_enabled',
        'manual_payment_enabled', 'manual_payment_label', 'manual_payment_qr_path',
        'manual_payment_wallet_id', 'manual_payment_instructions', 'manual_payment_bank_name',
        'manual_payment_account_name', 'manual_payment_account_number', 'manual_payment_branch',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'store_mode' => ShopStoreMode::class,
            'show_prices' => 'boolean',
            'social_links' => 'array',
            'shipping_flat_rate' => 'decimal:2',
            'esewa_enabled' => 'boolean',
            'khalti_enabled' => 'boolean',
            'imepay_enabled' => 'boolean',
            'cod_enabled' => 'boolean',
            'manual_payment_enabled' => 'boolean',
        ];
    }

    public function manualPaymentLabel(): string
    {
        return $this->manual_payment_label ?: 'Pay via QR / Bank transfer';
    }

    public function manualPaymentConfigured(): bool
    {
        return $this->manual_payment_enabled
            && $this->manualPaymentMethodsForDisplay()->isNotEmpty();
    }

    /** @return Collection<int, ShopManualPaymentMethod> */
    public function manualPaymentMethodsForDisplay(): Collection
    {
        if (! $this->manual_payment_enabled) {
            return collect();
        }

        $methods = $this->relationLoaded('manualPaymentMethods')
            ? $this->manualPaymentMethods
            : $this->manualPaymentMethods()->orderBy('sort_order')->get();

        $enabled = $methods
            ->where('is_enabled', true)
            ->filter(fn (ShopManualPaymentMethod $method): bool => $method->isConfigured())
            ->values();

        if ($enabled->isNotEmpty()) {
            return $enabled;
        }

        if ($this->manual_payment_qr_path || $this->manual_payment_account_number || $this->manual_payment_wallet_id) {
            return collect([ShopManualPaymentMethod::fromLegacyShop($this)]);
        }

        return collect();
    }

    public function manualPaymentQrUrl(): ?string
    {
        return $this->manualPaymentMethodsForDisplay()->first()?->qrUrl()
            ?? MediaUrl::fromPublicDisk($this->manual_payment_qr_path);
    }

    /** @return array<string, string> */
    public function manualPaymentBankDetails(): array
    {
        $method = $this->manualPaymentMethodsForDisplay()
            ->first(fn (ShopManualPaymentMethod $method): bool => $method->type->showsBankFields()
                || filled($method->account_number));

        if ($method !== null) {
            return array_filter([
                'bank_name' => $method->bank_name,
                'account_name' => $method->account_name,
                'account_number' => $method->account_number,
                'branch' => $method->branch,
            ], fn (?string $value) => filled($value));
        }

        return array_filter([
            'bank_name' => $this->manual_payment_bank_name,
            'account_name' => $this->manual_payment_account_name,
            'account_number' => $this->manual_payment_account_number,
            'branch' => $this->manual_payment_branch,
        ], fn (?string $value) => filled($value));
    }

    public function manualPaymentMethods(): HasMany
    {
        return $this->hasMany(ShopManualPaymentMethod::class)->orderBy('sort_order');
    }

    public function shippingZones(): HasMany
    {
        return $this->hasMany(ShippingZone::class);
    }

    public function shopUsers(): HasMany
    {
        return $this->hasMany(ShopUser::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'shop_users')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function popupAds(): HasMany
    {
        return $this->hasMany(ShopPopupAd::class);
    }

    public function heroSlides(): HasMany
    {
        return $this->hasMany(ShopHeroSlide::class);
    }

    public function pages(): HasMany
    {
        return $this->hasMany(ShopPage::class);
    }

    public function storeMode(): ShopStoreMode
    {
        return $this->store_mode ?? ShopStoreMode::FullStore;
    }

    public function checkoutEnabled(): bool
    {
        return $this->storeMode()->checkoutEnabled();
    }

    public function isCatalogOnly(): bool
    {
        return $this->storeMode() === ShopStoreMode::CatalogOnly;
    }

    public function showsPrices(): bool
    {
        return (bool) ($this->show_prices ?? true);
    }

    public function whatsappInquiryUrl(?string $message = null): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->inquiry_whatsapp);

        if ($digits === '') {
            $digits = preg_replace('/\D+/', '', (string) $this->support_phone);
        }

        if ($digits === '') {
            return null;
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            $digits = '977'.$digits;
        }

        $url = 'https://wa.me/'.$digits;

        if (filled($message)) {
            $url .= '?text='.rawurlencode($message);
        }

        return $url;
    }

    public function inquiryMailtoUrl(?string $subject = null): ?string
    {
        if (! filled($this->support_email)) {
            return null;
        }

        $query = filled($subject) ? '?subject='.rawurlencode($subject) : '';

        return 'mailto:'.$this->support_email.$query;
    }

    public function logoUrl(): ?string
    {
        return $this->brandingImageUrl($this->logo_path);
    }

    public function faviconUrl(): ?string
    {
        return $this->brandingImageUrl($this->favicon_path);
    }

    public function heroImageUrl(): ?string
    {
        return $this->brandingImageUrl($this->hero_image_path);
    }

    protected function brandingImageUrl(mixed $path): ?string
    {
        $path = self::normalizeImagePath($path);

        return MediaUrl::fromPublicDisk($path);
    }

    public static function normalizeImagePath(mixed $path): ?string
    {
        if (is_array($path)) {
            $path = collect($path)->filter()->first();
        }

        return filled($path) ? (string) $path : null;
    }

    public function cssVariables(): array
    {
        return [
            '--color-primary' => $this->primary_color ?: '#1a1a1a',
            '--color-secondary' => $this->secondary_color ?: '#4a4a4a',
            '--color-accent' => $this->accent_color ?: '#c9a962',
            '--shop-primary' => $this->primary_color ?: '#1a1a1a',
            '--shop-secondary' => $this->secondary_color ?: '#4a4a4a',
            '--shop-accent' => $this->accent_color ?: '#c9a962',
            '--shop-font' => $this->fontFamilyStack(),
        ];
    }

    public function fontFamilyStack(): string
    {
        return match ($this->font_family) {
            'inter' => 'Inter, ui-sans-serif, system-ui, sans-serif',
            'noto' => '"Noto Sans Devanagari", ui-sans-serif, system-ui, sans-serif',
            'figtree' => 'Figtree, ui-sans-serif, system-ui, sans-serif',
            default => 'Nunito, ui-sans-serif, system-ui, sans-serif',
        };
    }

    /** @return array<string, string> */
    public function configuredSocialLinks(): array
    {
        return ShopSocialLinks::configured($this->social_links);
    }

    /** @return list<string> */
    public function socialSameAsUrls(): array
    {
        return ShopSocialLinks::sameAs($this->social_links);
    }
}
