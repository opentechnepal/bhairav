<?php

namespace App\Providers;

use App\Support\ShopContext;
use App\View\Composers\CategoryNavComposer;
use App\View\Composers\SettingsComposer;
use App\View\Composers\ShopComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ShopServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ShopContext::class);
    }

    public function boot(): void
    {
        View::composer(['themes.*', 'store.*', 'components.shop.*', 'layouts.app', 'home'], ShopComposer::class);
        View::composer(['layouts.app', 'home', 'components.shop.header', 'store.home', 'store.products.index'], CategoryNavComposer::class);
        View::composer(['layouts.app', 'home', 'themes.*', 'store.*'], SettingsComposer::class);
    }
}
