<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\ShopServiceProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    ShopServiceProvider::class,
];
