@php
    use Filament\Support\View\Components\BadgeComponent;
    use Illuminate\View\ComponentAttributeBag;
@endphp

<div class="grid gap-6 xl:grid-cols-2">
    <x-filament::section
        heading="Orders by status"
        description="All orders created in this period, grouped by current status."
    >
        @if ($this->statusBreakdownTotalOrders() > 0)
            <x-slot name="afterHeader">
                <span class="shrink-0 text-sm font-medium text-gray-500 dark:text-gray-400">
                    {{ $this->statusBreakdownTotalOrders() }} total
                </span>
            </x-slot>
        @endif

        @if (count($this->statusBreakdown) > 0)
            <div class="fi-ta-ctn overflow-hidden rounded-lg ring-1 ring-gray-950/5 dark:ring-white/10">
                <table class="fi-ta-table w-full table-fixed text-start">
                    <colgroup>
                        <col style="width: 50%;" />
                        <col style="width: 14%;" />
                        <col style="width: 30%;" />
                        <col style="width: 6%;" />
                    </colgroup>
                    <thead>
                        <tr class="bg-gray-50 dark:bg-white/5">
                            <th scope="col" class="fi-ta-header-cell px-4 py-3 text-start text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                Status
                            </th>
                            <th scope="col" class="fi-ta-header-cell px-4 py-3 text-end text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                Orders
                            </th>
                            <th scope="col" class="fi-ta-header-cell px-4 py-3 text-end text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                Total
                            </th>
                            <th scope="col" class="fi-ta-header-cell px-2 py-3" aria-hidden="true"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach ($this->statusBreakdown as $row)
                            <tr
                                @if (filled($row['order_url'] ?? null))
                                    onclick="window.location={{ json_encode($row['order_url']) }}"
                                    class="cursor-pointer transition hover:bg-gray-50 dark:hover:bg-white/5"
                                @endif
                            >
                                <td class="px-4 py-3 align-middle">
                                    <div class="space-y-2">
                                        <span {{ (new ComponentAttributeBag)->color(BadgeComponent::class, $row['badge_color'])->class(['fi-badge fi-size-sm inline-flex w-fit']) }}>
                                            <span class="fi-badge-label-ctn">
                                                <span class="fi-badge-label">{{ $row['label'] }}</span>
                                            </span>
                                        </span>
                                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                            <div
                                                class="h-full rounded-full bg-primary-500 dark:bg-primary-400"
                                                style="width: {{ $row['percent'] }}%"
                                            ></div>
                                        </div>
                                        <span class="block text-xs text-gray-500 dark:text-gray-400">
                                            {{ $row['percent'] }}% of period orders
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-end align-middle text-sm font-medium tabular-nums text-gray-950 dark:text-white">
                                    {{ $row['count'] }}
                                </td>
                                <td class="px-4 py-3 text-end align-middle text-sm tabular-nums text-gray-600 dark:text-gray-300">
                                    {{ $this->formatMoney($row['total']) }}
                                </td>
                                <td class="px-2 py-3 text-end align-middle">
                                    @if (filled($row['order_url'] ?? null))
                                        <x-filament::icon
                                            icon="heroicon-m-chevron-right"
                                            class="inline-block h-4 w-4 text-gray-400"
                                        />
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                Click a row to filter orders by that status.
            </p>
        @else
            <div class="flex flex-col items-center justify-center py-10 text-center">
                <x-filament::icon
                    :icon="\Filament\Support\Icons\Heroicon::OutlinedInbox"
                    class="mb-3 h-10 w-10 text-gray-300 dark:text-gray-600"
                />
                <p class="font-medium text-gray-950 dark:text-white">No orders in this period</p>
                <p class="mt-1 max-w-sm text-sm text-gray-500 dark:text-gray-400">
                    Try a wider date range or check back after new orders are placed.
                </p>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section
        heading="Top products by revenue"
        :description="$this->canViewProducts() && count($this->topProducts) > 0
            ? 'Paid order line items in this period. Click a row to open the product in the catalog.'
            : 'Line items from paid orders in this period, ranked by revenue.'"
    >
        @if (count($this->topProducts) > 0)
            <div class="fi-ta-ctn overflow-hidden rounded-lg ring-1 ring-gray-950/5 dark:ring-white/10">
                <table class="fi-ta-table w-full table-fixed text-start">
                    <colgroup>
                        <col style="width: 3rem;" />
                        <col />
                        <col style="width: 4.5rem;" />
                        <col style="width: 8.5rem;" />
                    </colgroup>
                    <thead>
                        <tr class="bg-gray-50 dark:bg-white/5">
                            <th scope="col" class="fi-ta-header-cell px-3 py-3 text-start text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                #
                            </th>
                            <th scope="col" class="fi-ta-header-cell px-4 py-3 text-start text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                Product
                            </th>
                            <th scope="col" class="fi-ta-header-cell px-4 py-3 text-end text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                Qty
                            </th>
                            <th scope="col" class="fi-ta-header-cell px-4 py-3 text-end text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                Revenue
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach ($this->topProducts as $index => $row)
                            <tr
                                @if (filled($row['product_url'] ?? null))
                                    onclick="window.location={{ json_encode($row['product_url']) }}"
                                    class="cursor-pointer transition hover:bg-gray-50 dark:hover:bg-white/5"
                                @endif
                            >
                                <td class="px-3 py-3 align-middle text-sm font-semibold tabular-nums text-gray-500 dark:text-gray-400">
                                    {{ $index + 1 }}
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <span class="block truncate font-medium text-gray-950 dark:text-white">
                                        {{ $row['product_name'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-end align-middle text-sm tabular-nums text-gray-600 dark:text-gray-300">
                                    {{ $row['quantity'] }}
                                </td>
                                <td class="px-4 py-3 text-end align-middle text-sm font-semibold tabular-nums text-gray-950 dark:text-white">
                                    {{ $this->formatMoney($row['revenue']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="flex flex-col items-center justify-center py-10 text-center">
                <x-filament::icon
                    :icon="\Filament\Support\Icons\Heroicon::OutlinedShoppingBag"
                    class="mb-3 h-10 w-10 text-gray-300 dark:text-gray-600"
                />
                <p class="font-medium text-gray-950 dark:text-white">No product revenue yet</p>
                <p class="mt-1 max-w-sm text-sm text-gray-500 dark:text-gray-400">
                    Paid orders in this range will appear here once line items are recorded.
                </p>
            </div>
        @endif
    </x-filament::section>
</div>
