<?php

namespace Tests\Feature;

use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class WhatsappContactFabTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_storefront_renders_whatsapp_fab_with_nepal_auto_prefix(): void
    {
        $shop = Shop::where('slug', 'default')->firstOrFail();
        $shop->update([
            'inquiry_whatsapp' => '980-112-2334',
            'support_phone' => '9811111111',
        ]);

        $expectedMessage = rawurlencode(__('Hi :shop, I have a question about pet products.', ['shop' => $shop->name]));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('class="whatsapp-fab"', false)
            ->assertSee('aria-label="'.__('Chat with us on WhatsApp').'"', false)
            ->assertSee("https://wa.me/9779801122334?text={$expectedMessage}", false);
    }

    public function test_whatsapp_inquiry_url_keeps_existing_country_codes_and_non_nepal_numbers(): void
    {
        $shop = Shop::where('slug', 'default')->firstOrFail();

        $shop->update(['inquiry_whatsapp' => '+977 9801122334']);
        $this->assertSame('https://wa.me/9779801122334', $shop->whatsappInquiryUrl());

        $shop->update(['inquiry_whatsapp' => '9701122334']);
        $this->assertSame('https://wa.me/9779701122334', $shop->whatsappInquiryUrl());

        $shop->update(['inquiry_whatsapp' => '+1 (415) 555-1234']);
        $this->assertSame('https://wa.me/14155551234', $shop->whatsappInquiryUrl());

        $shop->update(['inquiry_whatsapp' => '4155551234']);
        $this->assertSame('https://wa.me/4155551234', $shop->whatsappInquiryUrl());
    }

    public function test_storefront_falls_back_to_support_phone_when_inquiry_whatsapp_is_empty(): void
    {
        $shop = Shop::where('slug', 'default')->firstOrFail();
        $shop->update([
            'inquiry_whatsapp' => null,
            'support_phone' => '9841234567',
        ]);

        $expectedMessage = rawurlencode(__('Hi :shop, I have a question about pet products.', ['shop' => $shop->name]));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('class="whatsapp-fab"', false)
            ->assertSee("https://wa.me/9779841234567?text={$expectedMessage}", false);
    }

    public function test_storefront_hides_whatsapp_fab_when_both_numbers_are_empty(): void
    {
        $shop = Shop::where('slug', 'default')->firstOrFail();
        $shop->update([
            'inquiry_whatsapp' => null,
            'support_phone' => null,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('class="whatsapp-fab"', false)
            ->assertDontSee('https://wa.me/', false);
    }
}
