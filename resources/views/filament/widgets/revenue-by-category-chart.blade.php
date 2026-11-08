@php
    use Filament\Widgets\View\Components\ChartWidgetComponent;
    use Illuminate\View\ComponentAttributeBag;

    $color = $this->getColor();
    $type = $this->getType();
    $maxHeight = $this->getMaxHeight();
    $hasMaxHeight = filled($maxHeight) && $maxHeight !== '100%';
    $hasData = filled($this->getCachedData()['labels'] ?? []);
@endphp

<x-filament-widgets::widget class="fi-wi-chart">
    <x-filament::section
        :description="$this->getDescription()"
        :heading="$this->getHeading()"
        :collapsible="$this->isCollapsible()"
    >
        @if ($hasData)
            <div
                @if ($pollingInterval = $this->getPollingInterval())
                    wire:poll.{{ $pollingInterval }}="updateChartData"
                @endif
            >
                <div
                    x-load
                    x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('chart', 'filament/widgets') }}"
                    wire:ignore
                    data-chart-type="{{ $type }}"
                    x-data="chart({
                                cachedData: @js($this->getCachedData()),
                                options: @js($this->getOptions()),
                                type: @js($type),
                            })"
                    {{
                        (new ComponentAttributeBag)
                            ->color(ChartWidgetComponent::class, $color)
                            ->class([
                                'fi-wi-chart-canvas-ctn',
                                'fi-wi-chart-canvas-ctn-no-aspect-ratio' => $hasMaxHeight,
                            ])
                    }}
                >
                    <canvas
                        x-ref="canvas"
                        @style([
                            'width: 100%',
                            'height: 100%; max-height: 100%' => ! $hasMaxHeight,
                            "max-height: {$maxHeight}" => $hasMaxHeight,
                        ])
                    ></canvas>

                    <span x-ref="backgroundColorElement" class="fi-wi-chart-bg-color"></span>
                    <span x-ref="borderColorElement" class="fi-wi-chart-border-color"></span>
                    <span x-ref="gridColorElement" class="fi-wi-chart-grid-color"></span>
                    <span x-ref="textColorElement" class="fi-wi-chart-text-color"></span>
                </div>
            </div>
        @else
            <div
                class="flex min-h-[8rem] flex-col items-center justify-center rounded-lg border border-dashed border-gray-200 bg-gray-50/50 px-6 py-6 text-center dark:border-gray-700 dark:bg-white/5"
            >
                <x-filament::icon
                    :icon="\Filament\Support\Icons\Heroicon::OutlinedChartPie"
                    class="mb-3 h-10 w-10 text-gray-300 dark:text-gray-600"
                />
                <p class="font-medium text-gray-950 dark:text-white">No category breakdown yet</p>
                <p class="mt-1 max-w-md text-sm text-gray-500 dark:text-gray-400">
                    Revenue by category appears when paid orders include products with categories assigned.
                </p>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
