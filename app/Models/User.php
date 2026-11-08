<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'phone', 'password', 'google_id', 'avatar'])]
#[Hidden(['password', 'remember_token', 'is_admin'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_banned' => 'boolean',
        ];
    }

    public function isBanned(): bool
    {
        return (bool) $this->is_banned;
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class);
    }

    public function shops(): BelongsToMany
    {
        return $this->belongsToMany(Shop::class, 'shop_users')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    public function isMerchantForShop(int $shopId): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->shops()
            ->where('shops.id', $shopId)
            ->whereIn('shop_users.role', ['merchant', 'super_admin'])
            ->exists();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->isBanned() || ! $this->hasVerifiedEmail()) {
            return false;
        }

        return $this->isAdmin() || $this->hasAnyRole(['super_admin', 'merchant', 'marketing']);
    }

    public function belongsToShop(int $shopId): bool
    {
        return $this->shops()->where('shops.id', $shopId)->exists();
    }

    public function avatarUrl(): ?string
    {
        if (! $this->avatar) {
            return null;
        }

        if (str_starts_with($this->avatar, 'http://') || str_starts_with($this->avatar, 'https://')) {
            return $this->avatar;
        }

        return Storage::disk('public')->url($this->avatar);
    }

    public function isLocalAvatar(): bool
    {
        return filled($this->avatar)
            && ! str_starts_with($this->avatar, 'http://')
            && ! str_starts_with($this->avatar, 'https://');
    }
}
