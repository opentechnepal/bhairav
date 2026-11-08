<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\CartException;
use App\Http\Controllers\Controller;
use App\Http\Resources\CartResource;
use App\Http\Responses\ApiResponse;
use App\Models\CartItem;
use App\Services\CartService;
use App\Support\ShopContext;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(protected CartService $cartService) {}

    public function show()
    {
        return new CartResource($this->cartService->getCart());
    }

    public function store(Request $request, ShopContext $shopContext)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'variant_id' => 'nullable|exists:product_variants,id',
            'quantity' => 'required|integer|min:1|max:99',
        ]);

        try {
            $this->cartService->addItem(
                (int) $validated['product_id'],
                isset($validated['variant_id']) ? (int) $validated['variant_id'] : null,
                (int) $validated['quantity'],
            );
        } catch (CartException $exception) {
            return ApiResponse::error(['cart' => [$exception->getMessage()]], $exception->getMessage(), 422);
        }

        return new CartResource($this->cartService->getCart());
    }

    public function update(Request $request, CartItem $cartItem)
    {
        $this->authorizeItem($cartItem);

        $validated = $request->validate([
            'quantity' => 'required|integer|min:0|max:99',
        ]);

        try {
            $this->cartService->updateItem($cartItem->id, (int) $validated['quantity']);
        } catch (CartException $exception) {
            return ApiResponse::error(['cart' => [$exception->getMessage()]], $exception->getMessage(), 422);
        }

        return new CartResource($this->cartService->getCart());
    }

    public function destroy(CartItem $cartItem)
    {
        $this->authorizeItem($cartItem);

        return new CartResource($this->cartService->removeItem($cartItem->id));
    }

    public function applyCoupon(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:64',
        ]);

        try {
            $this->cartService->applyCoupon($validated['code']);
        } catch (CartException $exception) {
            return ApiResponse::error(['coupon' => [$exception->getMessage()]], $exception->getMessage(), 422);
        }

        return new CartResource($this->cartService->getCart());
    }

    public function removeCoupon()
    {
        return new CartResource($this->cartService->removeCoupon());
    }

    public function merge(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 401);

        $validated = $request->validate([
            'session_id' => 'nullable|string|max:255',
        ]);

        $sessionId = $validated['session_id']
            ?? $request->header('X-Device-Id')
            ?? $request->header('device_id');

        $this->cartService->mergeGuestCart(
            $user,
            $sessionId ? $this->cartService->normalizeGuestSessionId($sessionId) : null,
        );

        return new CartResource($this->cartService->getCart());
    }

    protected function authorizeItem(CartItem $item): void
    {
        abort_unless($item->cart_id === $this->cartService->getCart()->id, 403);
    }
}
