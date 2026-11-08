<?php

namespace App\Services;

use App\Enums\OrderPaymentStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Payments\Contracts\WebhookGateway;
use App\Payments\PaymentManager;
use Illuminate\Http\Request;

/**
 * Resolves gateway callbacks/webhooks to a payment and marks the order paid (idempotent via OrderService).
 */
class PaymentCompletionService
{
    public function __construct(
        protected PaymentManager $payments,
        protected OrderService $orderService,
    ) {}

    public function resolvePayment(string $gateway, Request $request): ?Payment
    {
        if ($gateway === 'esewa') {
            $uuid = $request->input('transaction_uuid');
            if (! $uuid) {
                return null;
            }

            return Payment::query()
                ->where('gateway', 'esewa')
                ->where('transaction_uuid', $uuid)
                ->first();
        }

        if ($gateway === 'khalti') {
            $pidx = $request->input('pidx') ?? $request->input('transaction_id');
            if (! $pidx) {
                return null;
            }

            return Payment::query()
                ->where('gateway', 'khalti')
                ->where('transaction_ref', $pidx)
                ->first();
        }

        return null;
    }

    public function complete(string $gateway, Request $request, bool $fromWebhook = false): array
    {
        $payment = $this->resolvePayment($gateway, $request);

        if (! $payment) {
            return ['success' => false, 'message' => 'Payment record not found.', 'payment' => null];
        }

        $gatewayInstance = $this->payments->gateway($gateway);

        if ($fromWebhook) {
            if (! $gatewayInstance instanceof WebhookGateway) {
                return ['success' => false, 'message' => 'Gateway does not support webhooks.', 'payment' => $payment];
            }

            if (! $gatewayInstance->verifyWebhookSignature($request)) {
                return [
                    'success' => false,
                    'message' => 'Invalid webhook signature.',
                    'payment' => $payment,
                    'http_status' => 403,
                ];
            }

            $result = $gatewayInstance->handleWebhook($request);
        } else {
            $result = $gatewayInstance->verify($request, $payment);
        }

        if ($result->success) {
            $payment->update(['transaction_ref' => $result->transactionRef ?? $payment->transaction_ref]);
            $this->orderService->markAsPaid($payment->order, $payment, $result->payload);

            return ['success' => true, 'message' => 'Payment successful.', 'payment' => $payment->fresh('order')];
        }

        if ($result->trusted) {
            $payment->update([
                'status' => PaymentStatus::Failed,
                'payload' => array_merge($payment->payload ?? [], $result->payload ?? []),
            ]);

            $payment->order?->update([
                'payment_status' => OrderPaymentStatus::Failed,
            ]);
        }

        return [
            'success' => false,
            'message' => $result->message ?? 'Payment verification failed.',
            'payment' => $payment->fresh('order'),
        ];
    }
}
