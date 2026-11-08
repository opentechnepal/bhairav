<?php

namespace App\Models;

use App\Enums\MarketingContactSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MarketingContact extends Model
{
    protected $fillable = [
        'shop_id', 'email', 'name', 'phone', 'source', 'subscribed',
        'unsubscribed_at', 'unsubscribe_token', 'notes', 'order_count', 'total_spent', 'last_order_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (MarketingContact $contact) {
            $contact->unsubscribe_token ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'source' => MarketingContactSource::class,
            'subscribed' => 'boolean',
            'unsubscribed_at' => 'datetime',
            'total_spent' => 'decimal:2',
            'last_order_at' => 'datetime',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function campaignRecipients(): HasMany
    {
        return $this->hasMany(MarketingCampaignRecipient::class);
    }

    public function unsubscribe(): void
    {
        $this->update([
            'subscribed' => false,
            'unsubscribed_at' => now(),
        ]);
    }

    public function unsubscribeUrl(): string
    {
        return route('marketing.unsubscribe', $this->unsubscribe_token);
    }
}
