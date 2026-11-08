<?php

namespace App\Observers;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\MarketingContactService;
use Illuminate\Support\Facades\DB;

class OrderObserver
{
    public function __construct(
        protected MarketingContactService $contacts,
    ) {}

    public function creating(Order $order): void
    {
        if (filled($order->order_number) && str_starts_with($order->order_number, 'ORD-')) {
            return;
        }

        $order->order_number = DB::transaction(function () {
            $maxId = (int) Order::withTrashed()->lockForUpdate()->max('id');

            return sprintf('ORD-%s-%06d', now()->year, $maxId + 1);
        });
    }

    public function created(Order $order): void
    {
        OrderStatusHistory::create([
            'order_id' => $order->id,
            'status' => $order->status->value,
            'note' => 'Order placed',
            'changed_by' => $order->user_id,
            'created_at' => now(),
        ]);

        if (! filled($order->customer_email)) {
            return;
        }

        $this->contacts->syncFromOrder($order);
    }
}
