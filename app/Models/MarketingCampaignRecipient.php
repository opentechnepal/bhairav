<?php

namespace App\Models;

use App\Enums\MarketingCampaignRecipientStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingCampaignRecipient extends Model
{
    protected $fillable = [
        'marketing_campaign_id', 'marketing_contact_id', 'status',
        'error_message', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => MarketingCampaignRecipientStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MarketingCampaign::class, 'marketing_campaign_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(MarketingContact::class, 'marketing_contact_id');
    }
}
