<?php

namespace App\Services;

use App\Models\Shop;
use App\Models\ShopSetting;
use Illuminate\Support\Facades\Schema;

class SettingService
{
    /** @var array<string, string|null> */
    protected array $cache = [];

    public function __construct(
        protected Shop $shop,
    ) {}

    public static function forShop(Shop $shop): self
    {
        return new self($shop);
    }

    public function shop(): Shop
    {
        return $this->shop;
    }

    public function name(): string
    {
        return $this->shop->name;
    }

    public function logoUrl(): ?string
    {
        return $this->shop->logoUrl();
    }

    public function faviconUrl(): ?string
    {
        return $this->shop->faviconUrl();
    }

    /** @return array<string, string> */
    public function socialLinks(): array
    {
        return $this->shop->configuredSocialLinks();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key] ?? $default;
        }

        if (! Schema::hasTable('shop_settings')) {
            $this->cache[$key] = null;

            return $default;
        }

        $value = ShopSetting::query()
            ->where('shop_id', $this->shop->id)
            ->where('key', $key)
            ->value('value');

        $this->cache[$key] = $value;

        return $value ?? $default;
    }

    public function heroHeadline(): string
    {
        return (string) $this->get('hero_headline', $this->shop->name);
    }

    public function heroSubline(): string
    {
        return (string) $this->get('hero_subline', $this->shop->tagline ?? $this->shop->meta_description ?? '');
    }

    public function heroCtaLabel(): string
    {
        return (string) $this->get('hero_cta_label', 'Shop Now');
    }

    public function newsletterHeading(): string
    {
        return (string) $this->get('newsletter_heading', 'Stay in the loop');
    }

    public function newsletterSubline(): string
    {
        return (string) $this->get('newsletter_subline', 'New arrivals, offers, and stories — no spam.');
    }

    /** @return list<array{icon: string, title: string, text: string}> */
    public function valueProps(): array
    {
        $raw = $this->get('value_props');

        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && $decoded !== []) {
                return $decoded;
            }
        }

        return [
            [
                'icon' => 'leaf',
                'title' => 'Curated quality',
                'text' => 'Every product is selected for craftsmanship, ingredients, and everyday reliability.',
            ],
            [
                'icon' => 'truck',
                'title' => 'Reliable delivery',
                'text' => 'Fast, tracked shipping across Nepal with careful packaging on every order.',
            ],
            [
                'icon' => 'heart',
                'title' => 'Customer-first',
                'text' => 'Responsive support and hassle-free returns when something is not quite right.',
            ],
            [
                'icon' => 'shield',
                'title' => 'Secure checkout',
                'text' => 'Trusted local payment options and encrypted checkout you can count on.',
            ],
        ];
    }

    /** @return array<string, string> */
    public function cssVariables(): array
    {
        return [
            '--color-primary' => $this->shop->primary_color ?: '#1a1a1a',
            '--color-secondary' => $this->shop->secondary_color ?: '#4a4a4a',
            '--color-accent' => $this->shop->accent_color ?: '#c9a962',
            '--shop-primary' => $this->shop->primary_color ?: '#1a1a1a',
            '--shop-secondary' => $this->shop->secondary_color ?: '#4a4a4a',
            '--shop-accent' => $this->shop->accent_color ?: '#c9a962',
        ];
    }

    /** @return list<array{label: string, url: string}> */
    public function footerLinks(): array
    {
        return [
            ['label' => 'About', 'url' => $this->resolveFooterUrl('about')],
            ['label' => 'Contact', 'url' => $this->resolveFooterUrl('contact', $this->shop->support_email ? 'mailto:'.$this->shop->support_email : '#contact')],
            ['label' => 'Privacy Policy', 'url' => $this->resolveFooterUrl('privacy-policy')],
            ['label' => 'Terms', 'url' => $this->resolveFooterUrl('terms')],
        ];
    }

    protected function resolveFooterUrl(string $slug, string $fallback = '#'): string
    {
        if (! Schema::hasTable('shop_pages')) {
            return $fallback;
        }

        $exists = $this->shop->pages()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->exists();

        return $exists ? route('pages.show', $slug) : $fallback;
    }
}
