<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Order;
use App\Models\Product;
use App\Support\ShopContext;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ShopStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = -2;

    protected int|string|array $columnSpan = 'full';

    /** @var array<int, OrderStatus> */
    protected const PENDING_ORDER_STATUSES = [
        OrderStatus::Pending,
        OrderStatus::Confirmed,
    ];

    public static function canView(): bool
    {
        return ProductResource::canViewAny() || OrderResource::canViewAny();
    }

    protected function getStats(): array
    {
        $shopId = app(ShopContext::class)->id();
        $stats = [];

        if (ProductResource::canViewAny()) {
            $activeProducts = Product::query()
                ->where('shop_id', $shopId)
                ->where('is_active', true)
                ->count();

            $stats[] = Stat::make('Products', (string) Product::query()->where('shop_id', $shopId)->count())
                ->description('Active: '.$activeProducts)
                ->icon(Heroicon::OutlinedShoppingBag)
                ->url($this->productsListUrl());

            $stats[] = Stat::make('Low stock', (string) Product::query()
                ->where('shop_id', $shopId)
                ->where('is_active', true)
                ->where('stock_quantity', '<=', 5)
                ->count())
                ->description('5 or fewer units')
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->color('danger')
                ->url($this->lowStockProductsUrl());
        }

        if (OrderResource::canViewAny()) {
            $pendingOrders = Order::query()
                ->where('shop_id', $shopId)
                ->whereIn('status', self::PENDING_ORDER_STATUSES)
                ->count();

            $stats[] = Stat::make('Orders', (string) Order::query()->where('shop_id', $shopId)->count())
                ->description('All shop orders')
                ->icon(Heroicon::OutlinedShoppingCart)
                ->url($this->ordersListUrl());

            $stats[] = Stat::make('Pending orders', (string) $pendingOrders)
                ->description('Awaiting payment or fulfillment')
                ->icon(Heroicon::OutlinedClock)
                ->color($pendingOrders > 0 ? 'warning' : 'gray')
                ->url($this->pendingOrdersListUrl());
        }

        return $stats;
    }

    protected function productsListUrl(): ?string
    {
        if (! ProductResource::canViewAny()) {
            return null;
        }

        return ProductResource::getUrl('index');
    }

    protected function lowStockProductsUrl(): ?string
    {
        if (! ProductResource::canViewAny()) {
            return null;
        }

        return ProductResource::getUrl('index', [
            'sort' => 'stock:asc',
        ]);
    }

    protected function ordersListUrl(): ?string
    {
        if (! OrderResource::canViewAny()) {
            return null;
        }

        return OrderResource::getUrl('index');
    }

    protected function pendingOrdersListUrl(): ?string
    {
        if (! OrderResource::canViewAny()) {
            return null;
        }

        return OrderResource::getUrl('index', [
            'filters' => [
                'status' => [
                    'values' => array_map(
                        fn (OrderStatus $status): string => $status->value,
                        self::PENDING_ORDER_STATUSES,
                    ),
                ],
            ],
        ]);
    }
}
