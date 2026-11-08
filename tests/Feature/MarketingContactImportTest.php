<?php

namespace Tests\Feature;

use App\Enums\MarketingContactSource;
use App\Models\MarketingContact;
use App\Models\Shop;
use App\Services\MarketingContactService;
use App\Support\ShopContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class MarketingContactImportTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_import_dedupes_existing_emails(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        app(ShopContext::class)->set($shop);

        MarketingContact::create([
            'shop_id' => $shop->id,
            'email' => 'existing@example.com',
            'source' => MarketingContactSource::Manual,
            'subscribed' => true,
        ]);

        $service = app(MarketingContactService::class);
        $result = $service->importRows([
            ['email' => 'existing@example.com', 'name' => 'Dup'],
            ['email' => 'new@example.com', 'name' => 'New'],
        ]);

        $this->assertSame(1, $result['imported']);
        $this->assertSame(1, $result['skipped']);
        $this->assertDatabaseCount('marketing_contacts', 2);
    }

    public function test_parse_bulk_emails_splits_lines_and_commas(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        app(ShopContext::class)->set($shop);

        $rows = app(MarketingContactService::class)
            ->parseBulkEmails("a@test.com\nb@test.com, c@test.com")
            ->pluck('email')
            ->all();

        $this->assertEquals(['a@test.com', 'b@test.com', 'c@test.com'], $rows);
    }
}
