<?php

namespace App\View\Composers;

use App\Services\SettingService;
use App\Support\ShopContext;
use Illuminate\View\View;

class SettingsComposer
{
    public function __construct(protected ShopContext $shopContext) {}

    public function compose(View $view): void
    {
        if (! $this->shopContext->resolved()) {
            return;
        }

        $view->with('settings', SettingService::forShop($this->shopContext->get()));
    }
}
