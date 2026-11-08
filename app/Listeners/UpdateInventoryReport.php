<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Cache;

class UpdateInventoryReport implements ShouldQueue
{
    public function handle(OrderPlaced $event): void
    {
        Cache::forget('shop:'.$event->order->shop_id.':inventory_report');
        Cache::forget('shop:'.$event->order->shop_id.':low_stock_products');
    }
}
