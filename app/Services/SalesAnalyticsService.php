<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SalesAnalyticsService
{
    /** @var array<int, string> */
    protected array $paidStatuses = [
        OrderStatus::Confirmed->value,
        OrderStatus::Processing->value,
        OrderStatus::Shipped->value,
        OrderStatus::Delivered->value,
    ];

    public function __construct(
        protected int $shopId,
        protected Carbon $from,
        protected Carbon $to,
    ) {}

    public static function forShop(int $shopId, Carbon $from, Carbon $to): self
    {
        return new self($shopId, $from, $to);
    }

    /**
     * @return array{revenue: float, order_count: int, aov: float, gross_profit: ?float, margin_percent: ?float}
     */
    public function summary(): array
    {
        $orders = $this->paidOrdersQuery();
        $revenue = (float) $orders->sum('total');
        $count = (int) $orders->count();
        $aov = $count > 0 ? round($revenue / $count, 2) : 0.0;

        $profit = $this->grossProfit();

        return [
            'revenue' => $revenue,
            'order_count' => $count,
            'aov' => $aov,
            'gross_profit' => $profit['amount'],
            'margin_percent' => $profit['margin'],
        ];
    }

    /**
     * @return Collection<int, array{status: string, label: string, count: int, total: float}>
     */
    public function statusBreakdown(): Collection
    {
        return Order::query()
            ->where('shop_id', $this->shopId)
            ->whereBetween('created_at', [$this->from, $this->to])
            ->select('status', DB::raw('COUNT(*) as count'), DB::raw('SUM(total) as total'))
            ->groupBy('status')
            ->get()
            ->map(fn ($row) => [
                'status' => $row->status instanceof OrderStatus ? $row->status->value : (string) $row->status,
                'label' => $row->status instanceof OrderStatus ? $row->status->getLabel() : (string) $row->status,
                'count' => (int) $row->count,
                'total' => (float) $row->total,
            ]);
    }

    /**
     * @return Collection<int, array{product_name: string, revenue: float, quantity: int}>
     */
    public function topProducts(int $limit = 10): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.shop_id', $this->shopId)
            ->whereIn('orders.status', $this->paidStatuses)
            ->whereBetween('orders.created_at', [$this->from, $this->to])
            ->select(
                'order_items.product_name',
                DB::raw('SUM(order_items.line_total) as revenue'),
                DB::raw('SUM(order_items.quantity) as quantity'),
            )
            ->groupBy('order_items.product_name')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'product_name' => $row->product_name,
                'revenue' => (float) $row->revenue,
                'quantity' => (int) $row->quantity,
            ]);
    }

    /**
     * @return Collection<int, array{category: string, revenue: float}>
     */
    public function revenueByCategory(int $limit = 10): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->where('orders.shop_id', $this->shopId)
            ->whereIn('orders.status', $this->paidStatuses)
            ->whereBetween('orders.created_at', [$this->from, $this->to])
            ->select(
                DB::raw("COALESCE(categories.name, 'Uncategorized') as category"),
                DB::raw('SUM(order_items.line_total) as revenue'),
            )
            ->groupBy('category')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'category' => $row->category,
                'revenue' => (float) $row->revenue,
            ]);
    }

    /**
     * @return array{amount: ?float, margin: ?float}
     */
    protected function grossProfit(): array
    {
        $hasCost = DB::table('products')
            ->where('shop_id', $this->shopId)
            ->whereNotNull('cost_price')
            ->exists();

        if (! $hasCost) {
            return ['amount' => null, 'margin' => null];
        }

        $revenue = (float) $this->paidOrdersQuery()->sum('total');

        $cost = (float) OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.shop_id', $this->shopId)
            ->whereIn('orders.status', $this->paidStatuses)
            ->whereBetween('orders.created_at', [$this->from, $this->to])
            ->selectRaw('SUM(order_items.quantity * COALESCE(products.cost_price, 0)) as cost')
            ->value('cost');

        $profit = round($revenue - $cost, 2);
        $margin = $revenue > 0 ? round(($profit / $revenue) * 100, 1) : null;

        return ['amount' => $profit, 'margin' => $margin];
    }

    protected function paidOrdersQuery()
    {
        return Order::query()
            ->where('shop_id', $this->shopId)
            ->whereIn('status', $this->paidStatuses)
            ->whereBetween('created_at', [$this->from, $this->to]);
    }
}
