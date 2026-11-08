<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Responses\ApiResponse;
use App\Payments\PaymentManager;
use App\Services\CartService;
use App\Services\OrderService;
use App\Support\ManualPaymentMeta;
use App\Support\PaymentGateways;
use App\Support\ShopContext;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function store(
        Request $request,
        ShopContext $shopContext,
        CartService $cartService,
        OrderService $orderService,
        PaymentManager $payments,
    ) {
        $shop = $shopContext->get();
        $gateways = PaymentGateways::available($shop);

        $validated = $request->validate([
            'shipping_address_id' => 'nullable|integer',
            'address_id' => 'nullable|integer',
            'shipping_address' => 'nullable|array',
            'shipping_address.first_name' => 'required_with:shipping_address|string|max:100',
            'shipping_address.last_name' => 'required_with:shipping_address|string|max:100',
            'shipping_address.phone' => 'required_with:shipping_address|string|max:20',
            'shipping_address.address_line_1' => 'required_with:shipping_address|string|max:500',
            'shipping_address.city' => 'nullable|string|max:255',
            'shipping_address.state' => 'nullable|string|max:255',
            'shipping_address.province' => 'nullable|string|max:255',
            'shipping_address.district' => 'nullable|string|max:255',
            'shipping_address.country_code' => 'nullable|string|size:2',
            'name' => 'required_without_all:shipping_address_id,address_id,shipping_address|string',
            'email' => 'required_without_all:shipping_address_id,address_id,shipping_address|email',
            'phone' => ['required_without_all:shipping_address_id,address_id,shipping_address', 'regex:/^98[0-9]{8}$/'],
            'province' => 'required_without_all:shipping_address_id,address_id,shipping_address|string',
            'district' => 'required_without_all:shipping_address_id,address_id,shipping_address|string',
            'municipality' => 'nullable|string',
            'ward' => 'nullable|string',
            'street' => 'required_without_all:shipping_address_id,address_id,shipping_address|string',
            'payment_method' => 'nullable|in:'.implode(',', $gateways).',cash_on_delivery,bank_transfer',
            'payment_gateway' => 'nullable|in:'.implode(',', $gateways),
            'notes' => 'nullable|string|max:500',
        ]);

        $addressId = $validated['shipping_address_id'] ?? $validated['address_id'] ?? null;

        if ($addressId) {
            $address = $request->user()->addresses()->findOrFail($addressId);
            $validated['shipping_address'] = $address->toSnapshot($request->user()->email);
        }

        $paymentMethod = $validated['payment_method'] ?? $validated['payment_gateway'] ?? 'cod';
        $cart = $cartService->getCart();

        try {
            $order = $orderService->createFromCart($cart, [
                'shipping_address' => $validated['shipping_address'] ?? null,
                'shipping_address_id' => $addressId,
                'payment_method' => $paymentMethod,
                'notes' => $validated['notes'] ?? null,
                'name' => $validated['name'] ?? null,
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'province' => $validated['province'] ?? null,
                'district' => $validated['district'] ?? null,
                'municipality' => $validated['municipality'] ?? null,
                'ward' => $validated['ward'] ?? null,
                'street' => $validated['street'] ?? null,
            ]);
        } catch (OrderException $exception) {
            return ApiResponse::error(['checkout' => [$exception->getMessage()]], $exception->getMessage(), 422);
        }

        if (in_array($paymentMethod, ['cod', 'cash_on_delivery'], true)) {
            return ApiResponse::success(
                new OrderResource($order->load(['items', 'payment', 'statusHistory'])),
                ['message' => 'Order placed. Pay cash on delivery.'],
                201,
            );
        }

        if (in_array($paymentMethod, ['bank_transfer', 'manual'], true)) {
            return ApiResponse::success(
                new OrderResource($order->load(['items', 'payment', 'statusHistory'])),
                ['payment' => ManualPaymentMeta::forOrder($order)],
                201,
            );
        }

        $order->load(['items', 'payment', 'statusHistory', 'shop']);
        $result = $payments->gateway($paymentMethod)->initiate($order);

        $paymentMeta = match ($result->type) {
            'instructions' => ManualPaymentMeta::forOrder($order),
            default => [
                'type' => $result->type,
                'redirect_url' => $result->redirectUrl,
                'form_action' => $result->redirectUrl,
                'form_fields' => $result->formFields,
            ],
        };

        return ApiResponse::success(
            new OrderResource($order),
            ['payment' => $paymentMeta],
            201,
        );
    }
}
