<?php

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\EncryptCookies as Middleware;

class EncryptCookies extends Middleware
{
    /**
     * Popup ad seen/dismiss cookies are set client-side on dismiss; keep them plaintext.
     *
     * @var array<int, string>
     */
    protected $except = [];

    public function isDisabled($name): bool
    {
        if (parent::isDisabled($name)) {
            return true;
        }

        return str_starts_with($name, 'popup_ad_seen_')
            || str_starts_with($name, 'popup_ad_dismissed_');
    }
}
