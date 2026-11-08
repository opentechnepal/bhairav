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

/** eSewa ePay v2: form initiation, status lookup, and HMAC signature verification. */
class EsewaGateway implements WebhookGateway
{
    public function name(): string
    {
        return 'esewa';
    }

    protected function config(): array
    {
        return config('payments.esewa');
    }

    protected function urls(): array
    {
        $env = $this->config()['environment'] === 'live' ? 'live' : 'test';

        return $this->config()['urls'][$env];
    }

    public function initiate(Order $order): PaymentInitiationResult
    {
        $payment = $order->payment;
        $uuid = $payment->transaction_uuid;
        $amount = number_format((float) $order->total, 2, '.', '');
        $productCode = $this->config()['merchant_code'];
        $tax = '0';
        $charge = '0';
        $delivery = '0';

        $signedFields = 'total_amount,transaction_uuid,product_code';
        $signatureData = "total_amount={$amount},transaction_uuid={$uuid},product_code={$productCode}";
        $signature = base64_encode(hash_hmac('sha256', $signatureData, $this->config()['secret_key'], true));

        $fields = [
            'amount' => $amount,
            'tax_amount' => $tax,
            'product_service_charge' => $charge,
            'product_delivery_charge' => $delivery,
            'total_amount' => $amount,
            'transaction_uuid' => $uuid,
            'product_code' => $productCode,
            'signed_field_names' => $signedFields,
            'signature' => $signature,
            'success_url' => route('payments.esewa.success'),
            'failure_url' => route('payments.esewa.failure'),
        ];

        return PaymentInitiationResult::form($this->urls()['form'], $fields);
    }

    public function verify(Request $request, ?Payment $payment = null): PaymentVerificationResult
    {
        $data = $request->all();
        $productCode = $this->config()['merchant_code'];
        $total = $data['total_amount'] ?? null;
        $uuid = $data['transaction_uuid'] ?? null;

        if (! $total || ! $uuid) {
            return new PaymentVerificationResult(false, message: 'Missing eSewa parameters.');
        }

        if ($payment) {
            if ($payment->transaction_uuid !== $uuid) {
                return new PaymentVerificationResult(false, message: 'Transaction UUID mismatch.');
            }

            $expectedTotal = number_format((float) $payment->amount, 2, '.', '');
            if ($total !== $expectedTotal) {
                return new PaymentVerificationResult(false, message: 'Amount mismatch.');
            }
        }

        if (! $this->verifyIncomingSignature($data)) {
            return new PaymentVerificationResult(false, message: 'Invalid eSewa signature.');
        }

        $response = Http::get($this->urls()['status'], [
            'product_code' => $productCode,
            'total_amount' => $total,
            'transaction_uuid' => $uuid,
        ]);

        $body = $response->json();
        $status = $body['status'] ?? null;

        if ($status === 'COMPLETE') {
            return new PaymentVerificationResult(
                true,
                transactionRef: $data['transaction_code'] ?? $uuid,
                payload: $data,
                trusted: true,
            );
        }

        return new PaymentVerificationResult(false, payload: $data, message: 'Payment not complete.', trusted: true);
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        return $this->verifyIncomingSignature($request->all());
    }

    public function handleWebhook(Request $request): PaymentVerificationResult
    {
        $payment = Payment::query()
            ->where('gateway', 'esewa')
            ->where('transaction_uuid', $request->input('transaction_uuid'))
            ->first();

        return $this->verify($request, $payment);
    }

    protected function verifyIncomingSignature(array $data): bool
    {
        $secret = $this->config()['secret_key'];
        if (! $secret) {
            if (! PaymentWebhookSecurity::allowsUnsignedWebhooks()) {
                Log::warning('eSewa webhook rejected: secret key not configured');

                return false;
            }

            return true;
        }

        $signedFieldNames = $data['signed_field_names'] ?? null;
        $signature = $data['signature'] ?? null;

        if (! $signedFieldNames || ! $signature) {
            if (! PaymentWebhookSecurity::allowsUnsignedWebhooks()) {
                Log::warning('eSewa webhook rejected: missing signature fields');

                return false;
            }

            return true;
        }

        $parts = [];
        foreach (explode(',', $signedFieldNames) as $field) {
            $field = trim($field);
            if (array_key_exists($field, $data)) {
                $parts[] = "{$field}={$data[$field]}";
            }
        }

        $signatureData = implode(',', $parts);
        $expected = base64_encode(hash_hmac('sha256', $signatureData, $secret, true));

        return hash_equals($expected, $signature);
    }
}
