<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PasswordResetSession extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'email_hash',
        'reset_token',
        'expires_at',
        'used_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function isValid(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}
