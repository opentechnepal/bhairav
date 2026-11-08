<?php

namespace Tests\Feature;

use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class ShopSocialLinksTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_homepage_footer_and_json_ld_include_configured_social_urls(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        $shop->update([
            'social_links' => [
                'facebook' => 'https://facebook.com/testshop',
                'instagram' => 'https://instagram.com/testshop',
                'twitter' => '',
            ],
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('href="https://facebook.com/testshop"', false)
            ->assertSee('href="https://instagram.com/testshop"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee('aria-label="Facebook"', false)
            ->assertSee('aria-label="Instagram"', false)
            ->assertSee('"sameAs"', false)
            ->assertSee('https://facebook.com/testshop', false)
            ->assertSee('https://instagram.com/testshop', false)
            ->assertDontSee('aria-label="X (Twitter)"', false);
    }

    public function test_empty_social_links_hide_footer_icons_and_same_as(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        $shop->update(['social_links' => null]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertDontSee('aria-label="Social media"', false)
            ->assertDontSee('"sameAs"', false);
    }
}
