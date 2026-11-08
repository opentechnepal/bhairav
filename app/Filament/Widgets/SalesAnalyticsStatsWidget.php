<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Helpers\MoneyHelper;
use App\Services\SalesAnalyticsService;
use Carbon\Carbon;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

class SalesAnalyticsStatsWidget extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    /** @var array<int, string> */
    private const PAID_ORDER_STATUSES = [
        OrderStatus::Confirmed->value,
        OrderStatus::Processing->value,
        OrderStatus::Shipped->value,
        OrderStatus::Delivered->value,
    ];

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public int $shopId = 0;

    #[On('updateCharts')]
    public function refreshStats(): void
    {
        // Re-render stats when the page date range changes.
    }

    protected function getStats(): array
    {
        if (! $this->shopId || ! $this->dateFrom || ! $this->dateTo) {
            return [];
        }

        $summary = SalesAnalyticsService::forShop(
            $this->shopId,
            Carbon::parse($this->dateFrom)->startOfDay(),
            Carbon::parse($this->dateTo)->endOfDay(),
        )->summary();

        $ordersUrl = $this->paidOrdersUrl();
        $grossProfit = $summary['gross_profit'] ?? null;
        $productsUrl = ProductResource::canViewAny() ? ProductResource::getUrl('index') : null;

        return [
            Stat::make('Revenue', MoneyHelper::format($summary['revenue'] ?? 0))
                ->description('Paid orders in period')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('success')
                ->url($ordersUrl),
            Stat::make('Orders', (string) ($summary['order_count'] ?? 0))
                ->description('Paid orders in period')
                ->descriptionIcon(Heroicon::OutlinedShoppingCart)
                ->icon(Heroicon::OutlinedShoppingCart)
                ->color('primary')
                ->url($ordersUrl),
            Stat::make('Average order value', MoneyHelper::format($summary['aov'] ?? 0))
                ->description('Per paid order')
                ->descriptionIcon(Heroicon::OutlinedCalculator)
                ->icon(Heroicon::OutlinedCalculator)
                ->color('info')
                ->url($ordersUrl),
            Stat::make(
                'Gross profit',
                $grossProfit !== null ? MoneyHelper::format($grossProfit) : '—',
            )
                ->description(
                    $grossProfit !== null
                        ? ($summary['margin_percent'] ?? 0).'% margin'
                        : 'Set cost prices on products',
                )
                ->descriptionIcon(Heroicon::OutlinedChartPie)
                ->icon(Heroicon::OutlinedChartPie)
                ->color($grossProfit !== null ? 'warning' : 'gray')
                ->url($productsUrl),
        ];
    }

    protected function paidOrdersUrl(): ?string
    {
        if (! OrderResource::canViewAny()) {
            return null;
        }

        return OrderResource::getUrl('index', [
            'filters' => [
                'status' => [
                    'values' => self::PAID_ORDER_STATUSES,
                ],
            ],
        ]);
    }
}
