<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\PaymentCompletionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentCompletionService $paymentCompletion,
    ) {}

    public function esewaSuccess(Request $request)
    {
        return $this->handleReturn('esewa', $request);
    }

    public function esewaFailure(Request $request)
    {
        $result = $this->paymentCompletion->complete('esewa', $request);

        if ($result['payment']?->order) {
            $order = $result['payment']->order;
            $redirect = Auth::check() && Auth::id() === $order->user_id
                ? route('account.orders.show', $order)
                : route('orders.show', $order);

            $message = $result['success']
                ? 'Payment successful!'
                : ($result['message'] ?? 'eSewa payment was cancelled or failed. You can try paying again or cancel the order.');

            return redirect($redirect)
                ->with($result['success'] ? 'success' : 'error', $message);
        }

        return redirect()->route('home')->with('error', 'eSewa payment was cancelled or failed.');
    }

    public function khaltiReturn(Request $request)
    {
        return $this->handleReturn('khalti', $request);
    }

    protected function handleReturn(string $gateway, Request $request)
    {
        $result = $this->paymentCompletion->complete($gateway, $request);

        if (! $result['payment']) {
            return redirect()->route('home')->with('error', $result['message']);
        }

        $order = $result['payment']->order;

        if ($result['success']) {
            return redirect()->route('orders.show', $order)
                ->with('success', 'Payment successful!');
        }

        return redirect()->route('orders.show', $order)
            ->with('error', $result['message']);
    }
}
