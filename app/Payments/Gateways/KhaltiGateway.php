<?php

namespace App\Payments\Gateways;

use App\Models\Order;
use App\Models\Payment;
use App\Payments\Contracts\WebhookGateway;
use App\Payments\DTO\PaymentInitiationResult;
use App\Payments\DTO\PaymentVerificationResult;
use App\Support\PaymentWebhookSecurity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Khalti ePayment: API initiation/lookup and optional webhook HMAC verification. */
class KhaltiGateway implements WebhookGateway
{
    public function name(): string
    {
        return 'khalti';
    }

    protected function config(): array
    {
        return config('payments.khalti');
    }

    protected function urls(): array
    {
        $env = $this->config()['environment'] === 'live' ? 'live' : 'test';

        return $this->config()['urls'][$env];
    }

    public function initiate(Order $order): PaymentInitiationResult
    {
        $secret = $this->config()['secret_key'];
        if (! $secret) {
            throw new \RuntimeException('Khalti secret key is not configured.');
        }

        $amountPaisa = (int) round((float) $order->total * 100);

        $response = Http::withHeaders([
            'Authorization' => 'Key '.$secret,
        ])->post($this->urls()['initiate'], [
            'return_url' => route('payments.khalti.return'),
            'website_url' => config('app.url'),
            'amount' => $amountPaisa,
            'purchase_order_id' => $order->order_number,
            'purchase_order_name' => 'Order '.$order->order_number,
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Khalti initiation failed: '.$response->body());
        }

        $data = $response->json();
        $order->payment->update([
            'transaction_ref' => $data['pidx'] ?? null,
            'payload' => $data,
        ]);

        return PaymentInitiationResult::redirect($data['payment_url']);
    }

    public function verify(Request $request, ?Payment $payment = null): PaymentVerificationResult
    {
        $pidx = $request->input('pidx') ?? $request->input('transaction_id');
        if (! $pidx) {
            return new PaymentVerificationResult(false, message: 'Missing pidx.');
        }

        if ($payment && $payment->transaction_ref !== $pidx) {
            return new PaymentVerificationResult(false, message: 'Payment reference mismatch.');
        }

        $secret = $this->config()['secret_key'];
        $response = Http::withHeaders([
            'Authorization' => 'Key '.$secret,
        ])->post($this->urls()['lookup'], [
            'pidx' => $pidx,
        ]);

        $data = $response->json();
        $status = $data['status'] ?? null;

        if ($response->successful() && $status === 'Completed') {
            if ($payment) {
                $expectedPaisa = (int) round((float) $payment->amount * 100);
                $actualPaisa = (int) ($data['total_amount'] ?? 0);
                if ($actualPaisa !== $expectedPaisa) {
                    return new PaymentVerificationResult(false, payload: $data, message: 'Amount mismatch.', trusted: true);
                }

                if (($data['purchase_order_id'] ?? null) !== $payment->order->order_number) {
                    return new PaymentVerificationResult(false, payload: $data, message: 'Order reference mismatch.', trusted: true);
                }
            }

            return new PaymentVerificationResult(
                true,
                transactionRef: $pidx,
                payload: $data,
                trusted: true,
            );
        }

        if ($response->successful()) {
            return new PaymentVerificationResult(false, payload: $data ?? [], message: 'Khalti payment not completed.', trusted: true);
        }

        return new PaymentVerificationResult(false, payload: $data ?? [], message: 'Khalti payment not completed.');
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        $webhookSecret = $this->config()['webhook_secret'] ?? null;
        if (! $webhookSecret) {
            if (! PaymentWebhookSecurity::allowsUnsignedWebhooks()) {
                Log::warning('Khalti webhook rejected: webhook secret not configured');

                return false;
            }

            return true;
        }

        $signature = $request->header('X-Khalti-Signature')
            ?? $request->header('Authorization');

        if (! $signature) {
            return false;
        }

        $expected = hash_hmac('sha256', $request->getContent(), $webhookSecret);

        return hash_equals('Key '.$expected, $signature) || hash_equals($expected, $signature);
    }

    public function handleWebhook(Request $request): PaymentVerificationResult
    {
        $pidx = $request->input('pidx') ?? $request->input('transaction_id');
        $payment = Payment::query()
            ->where('gateway', 'khalti')
            ->where('transaction_ref', $pidx)
            ->first();

        return $this->verify($request, $payment);
    }
}
