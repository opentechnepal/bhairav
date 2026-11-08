<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Widgets\RevenueByCategoryChart;
use App\Filament\Widgets\SalesAnalyticsStatsWidget;
use App\Helpers\MoneyHelper;
use App\Services\SalesAnalyticsService;
use App\Support\ShopContext;
use BackedEnum;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class SalesAnalytics extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|\UnitEnum|null $navigationGroup = 'Analytics';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Sales analytics';

    protected static ?string $title = 'Sales analytics';

    protected static ?string $slug = 'sales-analytics';

    public ?string $period = '30d';

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    /** @var array<string, mixed> */
    public array $summary = [];

    /** @var array<int, array<string, mixed>> */
    public array $statusBreakdown = [];

    /** @var array<int, array<string, mixed>> */
    public array $topProducts = [];

    public function mount(): void
    {
        $this->applyPeriod();
        $this->loadAnalytics();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Report period')
                    ->description(fn (): string => $this->getDateRangeLabel())
                    ->schema([
                        Select::make('period')
                            ->label('Preset')
                            ->options([
                                '7d' => 'Last 7 days',
                                '30d' => 'Last 30 days',
                                'month' => 'This month',
                                'custom' => 'Custom range',
                            ])
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function () {
                                $this->applyPeriod();
                                $this->loadAnalytics();
                            }),
                        Grid::make(2)
                            ->visible(fn (): bool => $this->period === 'custom')
                            ->schema([
                                DatePicker::make('dateFrom')
                                    ->label('From')
                                    ->maxDate(fn (): ?string => $this->dateTo)
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->loadAnalytics()),
                                DatePicker::make('dateTo')
                                    ->label('To')
                                    ->minDate(fn (): ?string => $this->dateFrom)
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->loadAnalytics()),
                            ]),
                    ])
                    ->columns(['default' => 1, 'md' => 2]),
            ])
            ->statePath('');
    }

    public function content(Schema $schema): Schema
    {
        $shopId = app(ShopContext::class)->id();

        return $schema
            ->components([
                EmbeddedSchema::make('form'),
                Grid::make(1)
                    ->schema(fn (): array => $this->getWidgetsSchemaComponents([
                        SalesAnalyticsStatsWidget::make([
                            'shopId' => $shopId,
                            'dateFrom' => $this->dateFrom,
                            'dateTo' => $this->dateTo,
                        ]),
                    ])),
                View::make('filament.pages.sales-analytics-stats'),
                Grid::make(1)
                    ->schema(fn (): array => $this->getWidgetsSchemaComponents([
                        RevenueByCategoryChart::make([
                            'shopId' => $shopId,
                            'dateFrom' => $this->dateFrom,
                            'dateTo' => $this->dateTo,
                        ]),
                    ])),
            ]);
    }

    public function getHeading(): string|Htmlable
    {
        return 'Sales analytics';
    }

    public function getDateRangeLabel(): string
    {
        if (! $this->dateFrom || ! $this->dateTo) {
            return 'Select a date range to load analytics.';
        }

        $from = Carbon::parse($this->dateFrom);
        $to = Carbon::parse($this->dateTo);
        $days = (int) $from->diffInDays($to) + 1;

        return sprintf(
            '%s – %s (%d %s)',
            $from->format('M j, Y'),
            $to->format('M j, Y'),
            $days,
            $days === 1 ? 'day' : 'days',
        );
    }

    public function canViewOrders(): bool
    {
        return OrderResource::canViewAny();
    }

    public function canViewProducts(): bool
    {
        return ProductResource::canViewAny();
    }

    public function ordersUrlForStatus(string $status): ?string
    {
        if (! $this->canViewOrders()) {
            return null;
        }

        return OrderResource::getUrl('index', [
            'filters' => [
                'status' => [
                    'values' => [$status],
                ],
            ],
        ]);
    }

    public function productsUrlForName(string $name): ?string
    {
        if (! $this->canViewProducts()) {
            return null;
        }

        return ProductResource::getUrl('index', [
            'tableSearch' => $name,
        ]);
    }

    public function statusBadgeColor(string $status): string
    {
        $enum = OrderStatus::tryFrom($status);

        return $enum?->getColor() ?? 'gray';
    }

    public function statusBreakdownTotalOrders(): int
    {
        return (int) collect($this->statusBreakdown)->sum('count');
    }

    protected function applyPeriod(): void
    {
        $now = now();

        match ($this->period) {
            '7d' => [
                $this->dateFrom = $now->copy()->subDays(6)->toDateString(),
                $this->dateTo = $now->toDateString(),
            ],
            'month' => [
                $this->dateFrom = $now->copy()->startOfMonth()->toDateString(),
                $this->dateTo = $now->toDateString(),
            ],
            'custom' => null,
            default => [
                $this->dateFrom = $now->copy()->subDays(29)->toDateString(),
                $this->dateTo = $now->toDateString(),
            ],
        };
    }

    protected function loadAnalytics(): void
    {
        if (! $this->dateFrom || ! $this->dateTo) {
            return;
        }

        $service = SalesAnalyticsService::forShop(
            app(ShopContext::class)->id(),
            Carbon::parse($this->dateFrom)->startOfDay(),
            Carbon::parse($this->dateTo)->endOfDay(),
        );

        $this->summary = $service->summary();

        $statusRows = $service->statusBreakdown()->sortByDesc('count')->values();
        $statusTotal = (int) $statusRows->sum('count');

        $this->statusBreakdown = $statusRows
            ->map(function (array $row) use ($statusTotal): array {
                $count = (int) $row['count'];

                return [
                    ...$row,
                    'badge_color' => $this->statusBadgeColor($row['status']),
                    'percent' => $statusTotal > 0 ? (int) round(($count / $statusTotal) * 100) : 0,
                    'order_url' => $this->ordersUrlForStatus($row['status']),
                ];
            })
            ->all();

        $this->topProducts = collect($service->topProducts()->all())
            ->map(fn (array $row): array => [
                ...$row,
                'product_url' => $this->productsUrlForName($row['product_name']),
            ])
            ->all();

        $this->dispatch('updateCharts');
    }

    public function formatMoney(float|string|null $amount): string
    {
        return MoneyHelper::format($amount);
    }
}
