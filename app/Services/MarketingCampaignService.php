<?php

namespace App\Services;

use App\Enums\MarketingCampaignRecipientStatus;
use App\Enums\MarketingCampaignStatus;
use App\Mail\MarketingCampaignMail;
use App\Models\MarketingCampaign;
use App\Models\MarketingCampaignRecipient;
use App\Models\MarketingContact;
use App\Support\ShopContext;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MarketingCampaignService
{
    public function __construct(
        protected ShopContext $shopContext,
    ) {}

    public function prepareRecipients(MarketingCampaign $campaign): int
    {
        $shopId = $campaign->shop_id;

        $contacts = MarketingContact::query()
            ->where('shop_id', $shopId)
            ->where('subscribed', true)
            ->get();

        $campaign->recipients()->delete();

        foreach ($contacts as $contact) {
            MarketingCampaignRecipient::create([
                'marketing_campaign_id' => $campaign->id,
                'marketing_contact_id' => $contact->id,
                'status' => MarketingCampaignRecipientStatus::Pending,
            ]);
        }

        $count = $contacts->count();
        $campaign->update([
            'recipient_count' => $count,
            'sent_count' => 0,
            'failed_count' => 0,
        ]);

        return $count;
    }

    public function send(MarketingCampaign $campaign, int $chunkPauseMs = 100): array
    {
        $campaign->load('shop');
        $campaign->update(['status' => MarketingCampaignStatus::Sending]);

        if ($campaign->recipient_count === 0) {
            $this->prepareRecipients($campaign);
        }

        $sent = 0;
        $failed = 0;

        $campaign->recipients()
            ->with('contact')
            ->where('status', MarketingCampaignRecipientStatus::Pending)
            ->orderBy('id')
            ->chunkById(50, function ($recipients) use ($campaign, &$sent, &$failed, $chunkPauseMs) {
                foreach ($recipients as $recipient) {
                    try {
                        Mail::to($recipient->contact->email)
                            ->send(new MarketingCampaignMail($campaign, $recipient->contact));

                        $recipient->update([
                            'status' => MarketingCampaignRecipientStatus::Sent,
                            'sent_at' => now(),
                            'error_message' => null,
                        ]);
                        $sent++;
                    } catch (\Throwable $e) {
                        Log::warning('Marketing campaign send failed', [
                            'campaign_id' => $campaign->id,
                            'contact_id' => $recipient->marketing_contact_id,
                            'error' => $e->getMessage(),
                        ]);

                        $recipient->update([
                            'status' => MarketingCampaignRecipientStatus::Failed,
                            'error_message' => $e->getMessage(),
                        ]);
                        $failed++;
                    }

                    usleep($chunkPauseMs * 1000);
                }
            });

        $status = $failed > 0 && $sent === 0
            ? MarketingCampaignStatus::Failed
            : MarketingCampaignStatus::Sent;

        $campaign->update([
            'status' => $status,
            'sent_count' => $sent,
            'failed_count' => $failed,
            'sent_at' => now(),
        ]);

        return ['sent' => $sent, 'failed' => $failed];
    }
}
