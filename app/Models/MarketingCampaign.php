<?php

namespace App\Models;

use App\Enums\MarketingCampaignStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketingCampaign extends Model
{
    protected $fillable = [
        'shop_id', 'subject', 'body_html', 'status',
        'recipient_count', 'sent_count', 'failed_count', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => MarketingCampaignStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(MarketingCampaignRecipient::class);
    }

    public function isDraft(): bool
    {
        return $this->status === MarketingCampaignStatus::Draft;
    }
}
