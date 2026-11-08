<?php

namespace App\Http\Controllers;

use App\Services\PaymentCompletionService;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function __construct(
        protected PaymentCompletionService $paymentCompletion,
    ) {}

    public function esewa(Request $request)
    {
        $result = $this->paymentCompletion->complete('esewa', $request, fromWebhook: true);

        if (! $result['success']) {
            return response()->json(
                ['message' => $result['message']],
                $this->webhookFailureStatus($result),
            );
        }

        return response()->json(['message' => 'OK']);
    }

    public function khalti(Request $request)
    {
        $result = $this->paymentCompletion->complete('khalti', $request, fromWebhook: true);

        if (! $result['success']) {
            return response()->json(
                ['message' => $result['message']],
                $this->webhookFailureStatus($result),
            );
        }

        return response()->json(['message' => 'OK']);
    }

    protected function webhookFailureStatus(array $result): int
    {
        if (($result['http_status'] ?? null) === 403) {
            return 403;
        }

        return $result['payment'] ? 422 : 404;
    }
}
