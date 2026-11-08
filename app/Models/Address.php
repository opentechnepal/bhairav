<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = [
        'user_id', 'label', 'first_name', 'last_name', 'name', 'phone',
        'address_line_1', 'address_line_2', 'city', 'state', 'postal_code', 'country_code',
        'province', 'district', 'municipality', 'ward', 'street', 'is_default',
    ];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fullName(): string
    {
        if ($this->first_name || $this->last_name) {
            return trim("{$this->first_name} {$this->last_name}");
        }

        return (string) $this->name;
    }

    /** @return array<string, mixed> */
    public function toSnapshot(?string $email = null): array
    {
        return [
            'label' => $this->label,
            'first_name' => $this->first_name ?? explode(' ', $this->name ?? '', 2)[0] ?? '',
            'last_name' => $this->last_name ?? explode(' ', $this->name ?? '', 2)[1] ?? '',
            'name' => $this->fullName(),
            'phone' => $this->phone,
            'email' => $email,
            'address_line_1' => $this->address_line_1 ?? $this->street,
            'address_line_2' => $this->address_line_2,
            'city' => $this->city ?? $this->municipality,
            'state' => $this->state ?? $this->province,
            'district' => $this->district,
            'municipality' => $this->municipality,
            'ward' => $this->ward,
            'postal_code' => $this->postal_code,
            'country_code' => $this->country_code ?? 'NP',
            'street' => $this->street,
            'province' => $this->province,
        ];
    }
}
