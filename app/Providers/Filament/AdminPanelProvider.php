<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\LowStockProductsWidget;
use App\Filament\Widgets\OrdersDashboardStats;
use App\Filament\Widgets\RecentOrdersWidget;
use App\Filament\Widgets\RevenueChartWidget;
use App\Filament\Widgets\ShopStatsOverview;
use App\Http\Middleware\EnsureFilamentPanelAccess;
use App\Http\Middleware\IdentifyShop;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('Bhairav Pet Products')
            ->brandLogo(fn (): string => asset('images/bhairav-mark.svg'))
            ->brandLogoHeight('2rem')
            ->favicon(fn (): string => asset('images/bhairav-mark.svg'))
            ->colors([
                'primary' => Color::hex('#C8102E'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                OrdersDashboardStats::class,
                ShopStatsOverview::class,
                RecentOrdersWidget::class,
                RevenueChartWidget::class,
                LowStockProductsWidget::class,
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                IdentifyShop::class,
                EnsureFilamentPanelAccess::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->authMiddleware([
                EnsureFilamentPanelAccess::class,
                Authenticate::class,
            ])
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): HtmlString => new HtmlString(<<<'HTML'
                    <style>
                        .fi-wi-chart .fi-wi-chart-canvas-ctn {
                            aspect-ratio: auto !important;
                            max-height: 280px;
                        }

                        .fi-wi-chart .fi-wi-chart-canvas-ctn canvas {
                            max-height: 260px !important;
                        }
                    </style>
                    HTML),
            );
    }
}
