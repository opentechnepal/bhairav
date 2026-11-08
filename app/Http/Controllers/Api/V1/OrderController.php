<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Resources\OrderResource;
use App\Http\Responses\ApiResponse;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\OrderCancellationReasons;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function cancellationReasons()
    {
        return ApiResponse::success([
            'reasons' => OrderCancellationReasons::optionsForApi(),
        ]);
    }

    public function index(Request $request)
    {
        $orders = $request->user()
            ->orders()
            ->with(['items', 'payment'])
            ->latest()
            ->paginate(20);

        return OrderResource::collection($orders);
    }

    public function show(Order $order, Request $request)
    {
        if (! $order->belongsToUser($request->user())) {
            return ApiResponse::error(
                ['order' => ['You may only view your own orders.']],
                'This action is unauthorized.',
                403,
            );
        }

        $order->load(['items', 'payment', 'statusHistory.changedByUser']);

        return ApiResponse::success(new OrderResource($order));
    }

    public function cancel(CancelOrderRequest $request, Order $order, OrderService $orderService)
    {
        try {
            $order = $orderService->cancelByCustomer($order, $request->cancellationNote());
        } catch (OrderException $exception) {
            return ApiResponse::error(['order' => [$exception->getMessage()]], $exception->getMessage(), 422);
        }

        return ApiResponse::success(new OrderResource($order->load(['items', 'payment', 'statusHistory'])));
    }
}
