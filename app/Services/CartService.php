<?php

namespace App\Services;

use App\Enums\CouponType;
use App\Exceptions\CartException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Shop;
use App\Models\User;
use App\Support\ShopContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CartService
{
    public function __construct(protected ShopContext $shopContext) {}

    public function getCart(): Cart
    {
        return $this->resolveCart(loadRelations: true);
    }

    public function getItemCount(): int
    {
        $shopId = $this->shopContext->id();
        $userId = Auth::id();

        $query = CartItem::query()
            ->whereHas('cart', function ($cartQuery) use ($shopId, $userId) {
                $cartQuery->where('shop_id', $shopId);

                if ($userId) {
                    $cartQuery->where('user_id', $userId);
                } else {
                    $cartQuery
                        ->where('session_id', $this->resolveGuestSessionId())
                        ->whereNull('user_id');
                }
            });

        return (int) $query->sum('quantity');
    }

    /** @deprecated Use getCart() */
    public function getOrCreateCart(): Cart
    {
        return $this->getCart();
    }

    public function addItem(int $productId, ?int $variantId = null, int $quantity = 1): Cart
    {
        $product = Product::query()
            ->where('shop_id', $this->shopContext->id())
            ->where('is_active', true)
            ->findOrFail($productId);

        $variant = null;
        if ($variantId !== null) {
            $variant = ProductVariant::query()
                ->where('product_id', $product->id)
                ->where('is_active', true)
                ->findOrFail($variantId);
        }

        return $this->addProduct($product, $quantity, $variant);
    }

    public function addProduct(Product $product, int $quantity = 1, ?ProductVariant $variant = null): Cart
    {
        if ($quantity < 1) {
            throw CartException::insufficientStock();
        }

        $cart = $this->resolveCart();
        $unitPrice = $variant ? (float) $variant->finalPrice() : (float) $product->price;

        $existing = $cart->items()
            ->where('product_id', $product->id)
            ->where('product_variant_id', $variant?->id)
            ->first();

        $newQuantity = ($existing?->quantity ?? 0) + $quantity;
        $this->assertStockAvailable($product, $variant, $newQuantity);

        if ($existing) {
            $existing->update([
                'quantity' => $newQuantity,
                'unit_price' => $unitPrice,
            ]);
        } else {
            CartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
            ]);
        }

        return $this->resolveCart(loadRelations: true);
    }

    public function updateItem(int $cartItemId, int $quantity): Cart
    {
        $cart = $this->resolveCart();
        $item = $cart->items()->with(['product', 'variant'])->findOrFail($cartItemId);

        if ($quantity <= 0) {
            $item->delete();

            return $this->resolveCart(loadRelations: true);
        }

        $this->assertStockAvailable($item->product, $item->variant, $quantity);
        $item->update(['quantity' => $quantity]);

        return $this->resolveCart(loadRelations: true);
    }

    public function removeItem(int $cartItemId): Cart
    {
        return $this->updateItem($cartItemId, 0);
    }

    /** @deprecated Use updateItem() */
    public function updateQuantity(CartItem $item, int $quantity): void
    {
        $this->updateItem($item->id, $quantity);
    }

    public function applyCoupon(string $code): Cart
    {
        $cart = $this->resolveCart(loadRelations: true);
        $coupon = Coupon::query()
            ->where('shop_id', $this->shopContext->id())
            ->whereRaw('LOWER(code) = ?', [mb_strtolower(trim($code))])
            ->first();

        if (! $coupon) {
            throw CartException::invalidCoupon('Coupon code is not valid.');
        }

        $this->validateCouponForCart($coupon, $cart);
        $cart->update(['coupon_id' => $coupon->id]);
        $cart->refresh();

        return $cart;
    }

    public function removeCoupon(): Cart
    {
        $cart = $this->resolveCart();
        $cart->update(['coupon_id' => null]);
        $cart->setRelation('coupon', null);

        return $cart;
    }

    public function mergeGuestCart(User $user, ?string $guestSessionId = null): void
    {
        // Bind to the shop resolved by the request (IdentifyShop), never to the
        // configured default — on a tenant domain the default shop is a different store.
        $shop = $this->shopContext->get();
        $shopId = $shop->id;
        $sessionId = $guestSessionId ?? $this->resolveGuestSessionId();

        $guestCart = Cart::query()
            ->where('shop_id', $shopId)
            ->where('session_id', $sessionId)
            ->whereNull('user_id')
            ->with('items.product', 'items.variant', 'coupon')
            ->first();

        if (! $guestCart || $guestCart->items->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($guestCart, $user, $shopId) {
            $userCart = Cart::query()
                ->where('shop_id', $shopId)
                ->where('user_id', $user->id)
                ->first();

            if (! $userCart) {
                $guestCart->update([
                    'user_id' => $user->id,
                    'session_id' => null,
                ]);

                return;
            }

            foreach ($guestCart->items as $item) {
                $existing = $userCart->items()
                    ->where('product_id', $item->product_id)
                    ->where('product_variant_id', $item->product_variant_id)
                    ->first();

                $mergedQty = max($existing?->quantity ?? 0, $item->quantity);
                $available = $this->availableStock($item->product, $item->variant);
                $mergedQty = min($mergedQty, $available);

                if ($mergedQty <= 0) {
                    $existing?->delete();

                    continue;
                }

                if ($existing) {
                    $existing->update([
                        'quantity' => $mergedQty,
                        'unit_price' => $item->unit_price,
                    ]);
                } else {
                    $item->update(['cart_id' => $userCart->id]);
                }
            }

            if ($guestCart->coupon_id && ! $userCart->coupon_id) {
                $userCart->update(['coupon_id' => $guestCart->coupon_id]);
            }

            $guestCart->delete();
        });
    }

    /** @deprecated Use mergeGuestCart() */
    public function mergeGuestCartOnLogin(): void
    {
        if (! Auth::check()) {
            return;
        }

        $this->mergeGuestCart(Auth::user());
    }

    public function getCartSummary(?Cart $cart = null, float $shippingCost = 0): array
    {
        $cart = $cart ?? $this->getCart();
        $cart->loadMissing(['items.product.images', 'items.variant', 'coupon']);

        $subtotal = round($cart->subtotal(), 2);
        $discountAmount = 0.0;
        $discountType = null;
        $effectiveShipping = $shippingCost;

        if ($cart->coupon) {
            $discountType = $cart->coupon->type->value;

            if ($cart->coupon->type === CouponType::FreeShipping) {
                $discountAmount = round($shippingCost, 2);
                $effectiveShipping = 0.0;
            } else {
                $discountAmount = $cart->coupon->calculateDiscount($subtotal, $shippingCost);
            }
        }

        $taxAmount = round($subtotal * (float) config('shop.tax_rate', 0), 2);
        $total = round(max(0, $subtotal - $discountAmount + $effectiveShipping + $taxAmount), 2);

        return [
            'items' => $cart->items->map(fn (CartItem $item) => [
                'id' => $item->id,
                'product' => [
                    'id' => $item->product->id,
                    'name' => $item->product->name,
                    'slug' => $item->product->slug,
                ],
                'variant' => $item->variant ? [
                    'id' => $item->variant->id,
                    'name' => $item->variant->name,
                    'sku' => $item->variant->sku,
                ] : null,
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'subtotal' => $item->lineTotal(),
                'image_url' => $item->product->imageUrl(),
            ])->values()->all(),
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'discount_type' => $discountType,
            'shipping_cost' => round($effectiveShipping, 2),
            'tax_amount' => $taxAmount,
            'total' => $total,
            'coupon' => $cart->coupon ? [
                'code' => $cart->coupon->code,
                'type' => $cart->coupon->type->value,
                'value' => (float) $cart->coupon->value,
            ] : null,
            'item_count' => $cart->itemCount(),
        ];
    }

    public function clearCart(): void
    {
        $cart = $this->resolveCart();
        $cart->items()->delete();
        $cart->update(['coupon_id' => null]);
    }

    public function resolveGuestSessionId(): string
    {
        $deviceId = request()->header('X-Device-Id') ?? request()->header('device_id');

        if ($deviceId) {
            return 'device:'.trim($deviceId);
        }

        return session()->getId();
    }

    public function normalizeGuestSessionId(?string $sessionId): ?string
    {
        if ($sessionId === null || $sessionId === '') {
            return null;
        }

        return str_starts_with($sessionId, 'device:')
            ? $sessionId
            : 'device:'.$sessionId;
    }

    protected function resolveCart(bool $loadRelations = false): Cart
    {
        $shopId = $this->shopContext->id();
        $userId = Auth::id();

        $query = Cart::query()->where('shop_id', $shopId);

        if ($userId) {
            $query->where('user_id', $userId);
        } else {
            $query->where('session_id', $this->resolveGuestSessionId())->whereNull('user_id');
        }

        if ($loadRelations) {
            $query->with(['items.product.images', 'items.variant', 'coupon']);
        }

        $cart = $query->first();

        if ($cart) {
            return $cart;
        }

        return Cart::create([
            'shop_id' => $shopId,
            'user_id' => $userId,
            'session_id' => $userId ? null : $this->resolveGuestSessionId(),
        ]);
    }

    protected function assertStockAvailable(Product $product, ?ProductVariant $variant, int $quantity): void
    {
        if (! $product->is_active) {
            throw CartException::productUnavailable();
        }

        if ($quantity > $this->availableStock($product, $variant)) {
            throw CartException::insufficientStock();
        }
    }

    protected function availableStock(Product $product, ?ProductVariant $variant): int
    {
        if (! $product->track_stock) {
            return 999;
        }

        if ($variant) {
            return max(0, (int) $variant->stock_quantity);
        }

        if ($product->variants()->where('is_active', true)->exists()) {
            return max(0, (int) $product->variants()
                ->where('is_active', true)
                ->sum('stock_quantity'));
        }

        return max(0, (int) $product->stock_quantity);
    }

    protected function validateCouponForCart(Coupon $coupon, Cart $cart): void
    {
        if (! $coupon->isValidNow()) {
            throw CartException::invalidCoupon('This coupon is expired or inactive.');
        }

        $subtotal = $cart->subtotal();

        if ($coupon->min_order_amount !== null && $subtotal < (float) $coupon->min_order_amount) {
            throw CartException::invalidCoupon(
                'Order subtotal must be at least '.number_format((float) $coupon->min_order_amount, 2).' to use this coupon.',
            );
        }
    }
}
