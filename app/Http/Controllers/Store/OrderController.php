<?php

namespace App\Http\Controllers\Store;

use App\Helpers\SeoHelper;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Payments\PaymentManager;

class OrderController extends Controller
{
    public function index()
    {
        $orders = auth()->user()->orders()->latest()->paginate(10);

        $seo = SeoHelper::forNoIndex('My orders', route('orders.index'));

        return view('store.orders.index', compact('orders', 'seo'));
    }

    public function show(Order $order)
    {
        abort_unless($order->user_id === auth()->id(), 403);

        $seo = SeoHelper::forNoIndex(
            'Order '.$order->order_number,
            route('orders.show', $order),
        );

        return view('store.orders.show', compact('order', 'seo'));
    }

    public function paymentInstructions(Order $order)
    {
        abort_unless($order->user_id === auth()->id(), 403);
        abort_unless($order->isManualPayment(), 404);

        $shop = $order->shop ?? $order->load('shop')->shop;

        $seo = SeoHelper::forNoIndex(
            'Payment instructions',
            route('orders.payment-instructions', $order),
        );

        return view('store.orders.payment-instructions', compact('order', 'shop', 'seo'));
    }

    public function pay(Order $order, PaymentManager $payments)
    {
        abort_unless($order->user_id === auth()->id(), 403);
        abort_if($order->isPaid(), 400);

        $result = $payments->gateway($order->payment_gateway)->initiate($order);

        if ($result->type === 'instructions') {
            return redirect($result->redirectUrl);
        }

        if ($result->type === 'redirect') {
            return redirect()->away($result->redirectUrl);
        }

        return view('store.payments.esewa-form', [
            'action' => $result->redirectUrl,
            'fields' => $result->formFields,
        ]);
    }
}
