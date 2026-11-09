<?php

namespace App\Filament\Widgets;

use App\Services\SalesAnalyticsService;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Livewire\Attributes\On;

class RevenueByCategoryChart extends ChartWidget
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = 2;

    protected ?string $heading = 'Revenue by category';

    protected ?string $maxHeight = '240px';

    protected int|string|array $columnSpan = 'full';

    public function getMaxHeight(): ?string
    {
        return $this->maxHeight;
    }

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.revenue-by-category-chart';

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public int $shopId = 0;

    /** @var array<int, string> */
    protected array $chartColors = [
        '#C8102E',
        '#B8862F',
        '#8C1D2F',
        '#D4A24C',
        '#1D1D1D',
        '#6F625B',
        '#A65A4E',
        '#7A6A5F',
        '#C97B84',
        '#9E7B3A',
    ];

    protected function getType(): string
    {
        return 'doughnut';
    }

    public function getDescription(): ?string
    {
        if ($this->hasCategoryData()) {
            return 'Share of paid order revenue by product category (top 10).';
        }

        return 'No categorized paid orders in this period. Assign categories to products or wait for new sales.';
    }

    protected function hasCategoryData(): bool
    {
        $data = $this->getCachedData();

        return filled($data['labels'] ?? []);
    }

    #[On('updateCharts')]
    public function refreshChart(): void
    {
        $this->cachedData = null;
        $this->updateChartData();
    }

    protected function getData(): array
    {
        if (! $this->shopId || ! $this->dateFrom || ! $this->dateTo) {
            return ['datasets' => [], 'labels' => []];
        }

        $rows = SalesAnalyticsService::forShop(
            $this->shopId,
            Carbon::parse($this->dateFrom)->startOfDay(),
            Carbon::parse($this->dateTo)->endOfDay(),
        )->revenueByCategory();

        if ($rows->isEmpty()) {
            return ['datasets' => [], 'labels' => []];
        }

        $colors = [];
        $paletteCount = count($this->chartColors);
        for ($i = 0; $i < $rows->count(); $i++) {
            $colors[] = $this->chartColors[$i % $paletteCount];
        }

        return [
            'labels' => $rows->pluck('category')->all(),
            'datasets' => [
                [
                    'label' => 'Revenue',
                    'data' => $rows->pluck('revenue')->all(),
                    'backgroundColor' => $colors,
                    'borderWidth' => 2,
                    'borderColor' => '#ffffff',
                    'hoverOffset' => 6,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function getOptions(): ?array
    {
        if (! $this->hasCategoryData()) {
            return null;
        }

        return [
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => [
                        'boxWidth' => 12,
                        'padding' => 14,
                        'usePointStyle' => true,
                    ],
                ],
            ],
            'cutout' => '62%',
            'maintainAspectRatio' => false,
        ];
    }
}
