<?php

namespace App\Models;

use App\Enums\ManualPaymentMethodType;
use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopManualPaymentMethod extends Model
{
    protected $fillable = [
        'shop_id',
        'type',
        'label',
        'is_enabled',
        'qr_path',
        'wallet_id',
        'bank_name',
        'account_name',
        'account_number',
        'branch',
        'instructions',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => ManualPaymentMethodType::class,
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function isConfigured(): bool
    {
        return filled($this->qr_path)
            || filled($this->wallet_id)
            || filled($this->account_number);
    }

    public function qrUrl(): ?string
    {
        return MediaUrl::fromPublicDisk($this->qr_path);
    }

    /** @return list<array{label: string, value: string}> */
    public function detailRows(): array
    {
        $rows = [];

        if ($this->type->showsWalletId() && filled($this->wallet_id)) {
            $rows[] = [
                'label' => $this->type->walletIdLabel() ?? 'Account ID',
                'value' => (string) $this->wallet_id,
            ];
        }

        if ($this->type->showsBankFields() || filled($this->bank_name) || filled($this->account_number)) {
            foreach ([
                'bank_name' => 'Bank',
                'account_name' => 'Account name',
                'account_number' => 'Account number',
                'branch' => 'Branch',
            ] as $field => $label) {
                if (filled($this->{$field})) {
                    $rows[] = ['label' => $label, 'value' => (string) $this->{$field}];
                }
            }
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    public function toMetaArray(): array
    {
        return [
            'type' => $this->type->value,
            'label' => $this->label,
            'qr_url' => $this->qrUrl(),
            'wallet_id' => $this->wallet_id,
            'instructions' => $this->instructions,
            'details' => $this->detailRows(),
            'bank' => $this->type === ManualPaymentMethodType::Bank
                ? array_filter([
                    'bank_name' => $this->bank_name,
                    'account_name' => $this->account_name,
                    'account_number' => $this->account_number,
                    'branch' => $this->branch,
                ], fn (?string $value) => filled($value))
                : [],
        ];
    }

    public static function fromLegacyShop(Shop $shop): self
    {
        $type = ManualPaymentMethodType::Bank;

        if (filled($shop->manual_payment_wallet_id) && ! filled($shop->manual_payment_account_number)) {
            $type = ManualPaymentMethodType::Esewa;
        }

        $method = new self([
            'shop_id' => $shop->id,
            'type' => $type,
            'label' => $shop->manualPaymentLabel(),
            'is_enabled' => true,
            'qr_path' => $shop->manual_payment_qr_path,
            'wallet_id' => $shop->manual_payment_wallet_id,
            'bank_name' => $shop->manual_payment_bank_name,
            'account_name' => $shop->manual_payment_account_name,
            'account_number' => $shop->manual_payment_account_number,
            'branch' => $shop->manual_payment_branch,
            'instructions' => $shop->manual_payment_instructions,
            'sort_order' => 0,
        ]);
        $method->exists = false;

        return $method;
    }
}
