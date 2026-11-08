<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Models\ShopHeroSlide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class HeroCarouselTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_active_slide_appears_on_home_carousel(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        ShopHeroSlide::create([
            'shop_id' => $shop->id,
            'title' => 'Summer hero',
            'headline' => 'Big summer sale',
            'eyebrow' => 'Limited time',
            'image_path' => 'hero-slides/summer.jpg',
            'cta_label' => 'Shop deals',
            'is_active' => true,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-hero-carousel', false)
            ->assertSee('Big summer sale', false)
            ->assertSee('Limited time', false)
            ->assertSee('Shop deals', false);
    }

    public function test_expired_slide_falls_back_to_brand_hero(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        ShopHeroSlide::create([
            'shop_id' => $shop->id,
            'title' => 'Old promo',
            'headline' => 'Should not show',
            'image_path' => 'hero-slides/old.jpg',
            'is_active' => true,
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->subDay(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Should not show', false)
            ->assertSee('Everything your pet needs.', false)
            ->assertSee('Explore pet care', false);
    }

    public function test_brand_hero_renders_with_hero_image_when_no_slides(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        $shop->update(['hero_image_path' => 'shops/heroes/fallback.jpg']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Everything your pet needs.', false)
            ->assertSee('shops/heroes/fallback.jpg', false);
    }

    public function test_multiple_slides_render_carousel_markup(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        foreach (['First slide', 'Second slide'] as $i => $headline) {
            ShopHeroSlide::create([
                'shop_id' => $shop->id,
                'title' => "Slide {$i}",
                'headline' => $headline,
                'image_path' => "hero-slides/{$i}.jpg",
                'is_active' => true,
                'sort_order' => $i,
            ]);
        }

        $response = $this->get('/')->assertOk();

        $response->assertSee('data-hero-slide="0"', false);
        $response->assertSee('data-hero-slide="1"', false);
        $response->assertSee('First slide', false);
        $response->assertSee('Second slide', false);
        $response->assertSee('aria-roledescription="carousel"', false);
    }
}
