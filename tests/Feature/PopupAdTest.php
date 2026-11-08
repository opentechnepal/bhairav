<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Models\ShopPopupAd;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class PopupAdTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_active_popup_within_schedule_appears_on_home(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        $ad = ShopPopupAd::create([
            'shop_id' => $shop->id,
            'title' => 'Summer Sale',
            'image_path' => 'popup-ads/sale.jpg',
            'cta_label' => 'Shop now',
            'is_active' => true,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-popup-ad-id', false)
            ->assertSee('Summer Sale', false)
            ->assertSee('Shop now', false)
            ->assertSee('aria-label="Close promotion"', false)
            ->assertSee('data-popup-dismiss', false)
            ->assertSee('data-popup-cookie="'.ShopPopupAd::seenCookieName($shop->id, $ad->id).'"', false)
            ->assertSee('popup-ad-root', false)
            ->assertSee('data-popup-visible="1"', false)
            ->assertDontSee('x-data=', false)
            ->assertDontSee('@click="dismiss()"', false);
    }

    public function test_expired_popup_does_not_appear_on_home(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        ShopPopupAd::create([
            'shop_id' => $shop->id,
            'title' => 'Old Promo',
            'image_path' => 'popup-ads/old.jpg',
            'is_active' => true,
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->subDay(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('data-popup-ad-id', false)
            ->assertDontSee('Old Promo', false);
    }

    public function test_seen_cookie_prevents_popup_from_showing(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        $ad = ShopPopupAd::create([
            'shop_id' => $shop->id,
            'title' => 'Flash Deal',
            'image_path' => 'popup-ads/flash.jpg',
            'is_active' => true,
        ]);

        $cookieName = ShopPopupAd::seenCookieName($shop->id, $ad->id);

        $this->withCookie($cookieName, '1')
            ->get('/')
            ->assertOk()
            ->assertDontSee('data-popup-ad-id', false);
    }

    public function test_legacy_dismiss_cookie_prevents_popup_from_showing(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        $ad = ShopPopupAd::create([
            'shop_id' => $shop->id,
            'title' => 'Legacy Hidden',
            'image_path' => 'popup-ads/legacy.jpg',
            'is_active' => true,
        ]);

        $this->withCookie(ShopPopupAd::legacyDismissCookieName($ad->id), '1')
            ->get('/')
            ->assertOk()
            ->assertDontSee('data-popup-ad-id', false);
    }

    public function test_popup_only_shows_once_until_cookie_expires(): void
    {
        config(['shop.popup_ad_seen_cooldown_days' => 7]);

        $shop = Shop::where('slug', 'default')->first();

        $ad = ShopPopupAd::create([
            'shop_id' => $shop->id,
            'title' => 'Once Only',
            'image_path' => 'popup-ads/once.jpg',
            'is_active' => true,
        ]);

        $cookieName = ShopPopupAd::seenCookieName($shop->id, $ad->id);

        $first = $this->get('/');
        $first->assertOk()->assertSee('data-popup-ad-id', false);

        $setCookie = collect($first->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === $cookieName);

        $this->assertNull($setCookie, 'Seen cookie must not be set on first render; only after dismiss.');

        $this->withCookie($cookieName, '1')
            ->get('/')
            ->assertOk()
            ->assertDontSee('data-popup-ad-id', false);
    }

    public function test_dismiss_cookie_survives_return_to_home(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        $ad = ShopPopupAd::create([
            'shop_id' => $shop->id,
            'title' => 'Return Home',
            'image_path' => 'popup-ads/return.jpg',
            'is_active' => true,
        ]);

        $cookieName = ShopPopupAd::seenCookieName($shop->id, $ad->id);

        $this->get('/')->assertOk()->assertSee('data-popup-ad-id', false);

        $this->withCookie($cookieName, '1')
            ->get('/products')
            ->assertOk()
            ->assertDontSee('data-popup-ad-id', false);

        $this->withCookie($cookieName, '1')
            ->get('/')
            ->assertOk()
            ->assertDontSee('data-popup-ad-id', false)
            ->assertDontSee('Return Home', false);
    }

    public function test_shop_api_omits_popup_when_seen_cookie_present(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        $ad = ShopPopupAd::create([
            'shop_id' => $shop->id,
            'title' => 'API Hidden',
            'image_path' => 'popup-ads/api-hidden.jpg',
            'cta_label' => 'Browse',
            'is_active' => true,
        ]);

        $this->withCredentials()
            ->withCookie(ShopPopupAd::seenCookieName($shop->id, $ad->id), '1')
            ->getJson('/api/v1/shop')
            ->assertOk()
            ->assertJsonPath('data.popup_ad', null);
    }

    public function test_highest_priority_active_ad_wins(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        ShopPopupAd::create([
            'shop_id' => $shop->id,
            'title' => 'Low Priority',
            'image_path' => 'popup-ads/low.jpg',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        ShopPopupAd::create([
            'shop_id' => $shop->id,
            'title' => 'High Priority',
            'image_path' => 'popup-ads/high.jpg',
            'is_active' => true,
            'sort_order' => 10,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('High Priority', false)
            ->assertDontSee('Low Priority', false);
    }

    public function test_active_popup_does_not_appear_on_other_pages(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        ShopPopupAd::create([
            'shop_id' => $shop->id,
            'title' => 'Storewide Promo',
            'image_path' => 'popup-ads/storewide.jpg',
            'is_active' => true,
        ]);

        $this->get('/products')
            ->assertOk()
            ->assertDontSee('data-popup-ad-id', false)
            ->assertDontSee('Storewide Promo', false);
    }

    public function test_shop_api_includes_active_popup(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        ShopPopupAd::create([
            'shop_id' => $shop->id,
            'title' => 'API Promo',
            'image_path' => 'popup-ads/api.jpg',
            'cta_label' => 'Browse',
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/shop')
            ->assertOk()
            ->assertJsonPath('data.popup_ad.cta_label', 'Browse')
            ->assertJsonPath('data.popup_ad.image_url', asset('storage/popup-ads/api.jpg'));
    }

    public function test_popup_root_has_explicit_stacking_class(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        ShopPopupAd::create([
            'shop_id' => $shop->id,
            'title' => 'Stack Test',
            'image_path' => 'popup-ads/stack.jpg',
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('class="popup-ad-root', false)
            ->assertSee('fixed inset-0', false);
    }

    public function test_popup_renders_in_overlays_after_main_content(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        ShopPopupAd::create([
            'shop_id' => $shop->id,
            'title' => 'Overlay Promo',
            'image_path' => 'popup-ads/overlay.jpg',
            'is_active' => true,
        ]);

        $html = $this->get('/')->assertOk()->getContent();
        $mainEnd = strrpos($html, '</main>');
        $popupPos = strpos($html, 'data-popup-ad-id');

        $this->assertNotFalse($mainEnd);
        $this->assertNotFalse($popupPos);
        $this->assertGreaterThan($mainEnd, $popupPos);
    }

    public function test_scheduled_future_popup_does_not_appear(): void
    {
        Carbon::setTestNow('2026-06-02 12:00:00');

        $shop = Shop::where('slug', 'default')->first();

        ShopPopupAd::create([
            'shop_id' => $shop->id,
            'title' => 'Future Promo',
            'image_path' => 'popup-ads/future.jpg',
            'is_active' => true,
            'starts_at' => now()->addDay(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('data-popup-ad-id', false);

        Carbon::setTestNow();
    }
}
