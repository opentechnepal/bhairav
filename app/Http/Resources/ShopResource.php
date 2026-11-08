<?php

namespace App\Http\Resources;

use App\Models\Shop;
use App\Models\ShopPopupAd;
use App\Support\PaymentGateways;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShopResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return array_merge($this->cachedPayload(), [
            'popup_ad' => self::popupAdPayload($this->resource, $request),
        ]);
    }

    /** @return array<string, mixed> */
    public static function cachedPayload(Shop $shop): array
    {
        return [
            'name' => $shop->name,
            'tagline' => $shop->tagline,
            'logo_url' => $shop->logoUrl(),
            'favicon_url' => $shop->faviconUrl(),
            'colors' => [
                'primary' => $shop->primary_color,
                'secondary' => $shop->secondary_color,
                'accent' => $shop->accent_color,
            ],
            'font_family' => $shop->font_family,
            'theme_key' => $shop->theme_key,
            'support_email' => $shop->support_email,
            'support_phone' => $shop->support_phone,
            'shipping_flat_rate' => (float) $shop->shipping_flat_rate,
            'payment_gateways' => PaymentGateways::available($shop),
        ];
    }

    /** @return array<string, mixed>|null */
    public static function popupAdPayload(Shop $shop, Request $request): ?array
    {
        $popupAd = ShopPopupAd::currentForShopIfUnseen($shop->id, $request);

        if (! $popupAd) {
            return null;
        }

        return [
            'id' => $popupAd->id,
            'image_url' => $popupAd->imageUrl(),
            'cta_label' => $popupAd->cta_label,
            'cta_url' => $popupAd->ctaHref(),
        ];
    }
}
