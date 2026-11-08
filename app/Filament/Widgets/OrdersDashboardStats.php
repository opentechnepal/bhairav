<?php

namespace App\Filament\Widgets;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Support\ShopContext;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrdersDashboardStats extends StatsOverviewWidget
{
    protected static ?int $sort = -3;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return OrderResource::canViewAny();
    }

    protected function getStats(): array
    {
        $shopId = app(ShopContext::class)->id();
        $today = Order::query()
            ->where('shop_id', $shopId)
            ->whereDate('created_at', today());

        $todayCount = (clone $today)->count();
        $todayRevenue = (float) (clone $today)
            ->whereIn('payment_status', [OrderPaymentStatus::Paid, OrderPaymentStatus::Pending])
            ->where('status', '!=', OrderStatus::Cancelled)
            ->sum('total');

        $pendingCount = Order::query()
            ->where('shop_id', $shopId)
            ->where('status', OrderStatus::Pending)
            ->count();

        return [
            Stat::make("Today's orders", (string) $todayCount)
                ->description('Revenue: Rs. '.number_format($todayRevenue, 2))
                ->icon(Heroicon::OutlinedShoppingCart)
                ->url(OrderResource::getUrl('index')),
            Stat::make('Pending orders', (string) $pendingCount)
                ->description('Action required')
                ->icon(Heroicon::OutlinedClock)
                ->color($pendingCount > 0 ? 'warning' : 'gray')
                ->url(OrderResource::getUrl('index', ['filters' => ['status' => ['values' => [OrderStatus::Pending->value]]]])),
        ];
    }
}
