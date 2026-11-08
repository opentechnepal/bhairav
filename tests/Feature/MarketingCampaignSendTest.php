<?php

namespace Tests\Feature;

use App\Enums\MarketingCampaignStatus;
use App\Enums\MarketingContactSource;
use App\Models\MarketingCampaign;
use App\Models\MarketingContact;
use App\Models\Shop;
use App\Services\MarketingCampaignService;
use App\Support\ShopContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class MarketingCampaignSendTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_campaign_sends_to_subscribed_contacts(): void
    {
        Mail::fake();

        $shop = Shop::where('slug', 'default')->first();
        app(ShopContext::class)->set($shop);

        foreach (['one@test.com', 'two@test.com', 'optout@test.com'] as $i => $email) {
            MarketingContact::create([
                'shop_id' => $shop->id,
                'email' => $email,
                'source' => MarketingContactSource::Manual,
                'subscribed' => $i < 2,
            ]);
        }

        $campaign = MarketingCampaign::create([
            'shop_id' => $shop->id,
            'subject' => 'Summer sale',
            'body_html' => '<p>Hello</p>',
            'status' => MarketingCampaignStatus::Draft,
        ]);

        $service = app(MarketingCampaignService::class);
        $service->prepareRecipients($campaign);
        $result = $service->send($campaign->fresh());

        $this->assertSame(2, $result['sent']);
        $this->assertSame(0, $result['failed']);
        Mail::assertSentCount(2);
        $this->assertSame(MarketingCampaignStatus::Sent, $campaign->fresh()->status);
    }
}
