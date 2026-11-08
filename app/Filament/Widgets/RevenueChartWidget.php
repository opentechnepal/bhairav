<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Support\ShopContext;
use Filament\Widgets\ChartWidget;

class RevenueChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Revenue (last 30 days)';

    protected ?string $maxHeight = '260px';

    protected int|string|array $columnSpan = 'full';

    public function getMaxHeight(): ?string
    {
        return $this->maxHeight;
    }

    public static function canView(): bool
    {
        return OrderResource::canViewAny();
    }

    protected function getData(): array
    {
        $shopId = app(ShopContext::class)->id();
        $labels = [];
        $data = [];

        for ($i = 29; $i >= 0; $i--) {
            $date = today()->subDays($i);
            $labels[] = $date->format('M d');
            $data[] = (float) Order::query()
                ->where('shop_id', $shopId)
                ->whereDate('created_at', $date)
                ->where('status', '!=', OrderStatus::Cancelled)
                ->sum('total');
        }

        return [
            'datasets' => [
                [
                    'label' => 'Revenue (Rs.)',
                    'data' => $data,
                    'backgroundColor' => 'rgba(13, 148, 136, 0.6)',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function getOptions(): ?array
    {
        return [
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'x' => [
                    'ticks' => [
                        'maxRotation' => 0,
                        'autoSkip' => true,
                        'maxTicksLimit' => 10,
                    ],
                ],
            ],
        ];
    }
}
