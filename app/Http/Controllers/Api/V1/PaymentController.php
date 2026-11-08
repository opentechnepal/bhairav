<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Responses\ApiResponse;
use App\Models\Order;
use App\Services\PaymentCompletionService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function verify(
        Request $request,
        Order $order,
        PaymentCompletionService $paymentCompletion,
    ) {
        abort_unless($order->belongsToUser(auth()->user()), 403);

        $result = $paymentCompletion->complete($order->payment_gateway, $request);

        return ApiResponse::success(
            new OrderResource($order->fresh(['items', 'payment'])),
            ['verified' => $result['success'], 'message' => $result['message']],
        );
    }
}
