<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Support\ShopContext;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Export CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn (): StreamedResponse => $this->exportOrdersCsv()),
            CreateAction::make(),
        ];
    }

    protected function exportOrdersCsv(): StreamedResponse
    {
        $shopId = app(ShopContext::class)->id();
        $filename = 'orders-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($shopId): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'order_number', 'status', 'customer_name', 'customer_email', 'customer_phone',
                'total', 'subtotal', 'shipping_amount', 'payment_gateway', 'tracking_number', 'created_at',
            ]);

            Order::query()
                ->where('shop_id', $shopId)
                ->orderByDesc('created_at')
                ->chunk(200, function ($orders) use ($handle): void {
                    foreach ($orders as $order) {
                        fputcsv($handle, [
                            $order->order_number,
                            $order->status->value,
                            $order->customer_name,
                            $order->customer_email,
                            $order->customer_phone,
                            $order->total,
                            $order->subtotal,
                            $order->shipping_amount,
                            $order->payment_gateway,
                            $order->tracking_number,
                            $order->created_at?->toDateTimeString(),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
