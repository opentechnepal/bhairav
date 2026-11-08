<?php

namespace App\Services;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;

class OrderInvoiceService
{
    public function generatePdf(Order $order): \Barryvdh\DomPDF\PDF
    {
        $order->load(['items', 'shop', 'user']);

        return Pdf::loadView('pdf.order-invoice', [
            'order' => $order,
            'shop' => $order->shop,
        ])->setPaper('a4');
    }
}
