<?php

return [
    'default_slug' => env('SHOP_DEFAULT_SLUG', 'default'),

    /*
    |--------------------------------------------------------------------------
    | Currency
    |--------------------------------------------------------------------------
    |
    | ISO 4217 code for payments/API; prefix is used for storefront and admin UI.
    |
    */

    'currency' => env('SHOP_CURRENCY', 'NPR'),
    'currency_prefix' => env('SHOP_CURRENCY_PREFIX', 'Rs. '),

    /** Decimal rate applied to cart subtotal (e.g. 0.13 for 13% VAT). */
    'tax_rate' => (float) env('SHOP_TAX_RATE', 0),

    /*
    |--------------------------------------------------------------------------
    | Mobile payment deep link (Flutter WebView handoff)
    |--------------------------------------------------------------------------
    |
    | Example: nepalshop://payment/return?order_uuid=...&pidx=...
    |
    */

    'mobile_payment_return_scheme' => env('MOBILE_PAYMENT_RETURN_SCHEME', 'nepalshop'),
    'mobile_payment_return_host' => env('MOBILE_PAYMENT_RETURN_HOST', 'payment'),

    /*
    |--------------------------------------------------------------------------
    | Popup ad "seen" cooldown
    |--------------------------------------------------------------------------
    |
    | After a visitor sees (or dismisses) the storefront popup, it stays hidden
    | for this many days via the popup_ad_seen_{shopId}_{adId} cookie.
    |
    */

    'popup_ad_seen_cooldown_days' => (int) env('SHOP_POPUP_AD_SEEN_COOLDOWN_DAYS', 7),

    /*
    |--------------------------------------------------------------------------
    | Catalog / API response cache TTLs (seconds)
    |--------------------------------------------------------------------------
    |
    | Used when CACHE_STORE=redis (recommended production). Keys are scoped by
    | shop_id and busted via CatalogCacheService when admin edits land.
    |
    */

    'cache' => [
        'api_ttl' => (int) env('SHOP_API_CACHE_TTL', 600),
        'homepage_ttl' => (int) env('SHOP_HOMEPAGE_CACHE_TTL', 120),
    ],
];
