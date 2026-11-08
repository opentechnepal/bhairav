<?php

namespace Tests\Feature;

use App\Enums\ShopStoreMode;
use App\Models\MarketingContact;
use App\Models\Shop;
use App\Models\ShopPage;
use App\Services\ProductCsvImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class WhiteLabelShopTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_catalog_only_shop_hides_cart_routes(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        $shop->update(['store_mode' => ShopStoreMode::CatalogOnly]);

        $this->get(route('products.index'))->assertOk();
        $this->get(route('cart.index'))->assertNotFound();
    }

    public function test_custom_domain_resolves_shop(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        $shop->update(['domain' => 'boutique.test']);

        $this->get('http://boutique.test/')
            ->assertOk()
            ->assertSee($shop->name);
    }

    public function test_content_page_renders_in_footer(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        ShopPage::create([
            'shop_id' => $shop->id,
            'slug' => 'about',
            'title' => 'About us',
            'body' => '<p>Our story</p>',
            'is_published' => true,
        ]);

        $this->get(route('pages.show', 'about'))
            ->assertOk()
            ->assertSee('About us')
            ->assertSee('Our story');

        $this->get(route('home'))->assertSee('About us');
    }

    public function test_marketing_unsubscribe_flow(): void
    {
        $shop = Shop::where('slug', 'default')->first();

        $contact = MarketingContact::create([
            'shop_id' => $shop->id,
            'email' => 'buyer@example.com',
            'name' => 'Buyer',
            'source' => 'manual',
            'subscribed' => true,
        ]);

        $this->get(route('marketing.unsubscribe', $contact->unsubscribe_token))
            ->assertOk()
            ->assertSee('Unsubscribe');

        $this->post(route('marketing.unsubscribe.confirm', $contact->unsubscribe_token))
            ->assertOk()
            ->assertSee('unsubscribed');

        $contact->refresh();
        $this->assertFalse($contact->subscribed);
    }

    public function test_product_csv_importer_creates_product(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        $path = storage_path('app/test-import.csv');
        file_put_contents($path, "name,price,stock\nTest CSV Product,999,5\n");

        $result = app(ProductCsvImporter::class)->import($shop, $path);

        $this->assertSame(1, $result['created']);
        $this->assertDatabaseHas('products', [
            'shop_id' => $shop->id,
            'name' => 'Test CSV Product',
        ]);

        @unlink($path);
    }
}
