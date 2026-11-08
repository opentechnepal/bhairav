<?php

namespace App\Http\Controllers\Store;

use App\Exceptions\CartException;
use App\Helpers\MoneyHelper;
use App\Helpers\SeoHelper;
use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Support\ShopContext;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(protected CartService $cartService) {}

    public function index()
    {
        $summary = $this->cartService->getCartSummary();
        $seo = SeoHelper::forNoIndex('Cart', route('cart.index'));

        return view('store.cart.index', compact('summary', 'seo'));
    }

    public function drawer()
    {
        $summary = $this->cartService->getCartSummary();

        return view('store.cart.drawer', compact('summary'));
    }

    public function badge()
    {
        $count = $this->cartService->getItemCount();

        return view('store.cart.badge', compact('count'));
    }

    public function mini()
    {
        return $this->badge();
    }

    public function store(Request $request, ShopContext $shopContext)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'variant_id' => 'nullable|exists:product_variants,id',
            'quantity' => 'required|integer|min:1|max:99',
        ]);

        $product = Product::query()
            ->where('shop_id', $shopContext->id())
            ->withCount(['variants' => fn ($query) => $query->where('is_active', true)])
            ->findOrFail($validated['product_id']);

        if ($product->variants_count > 0 && ! isset($validated['variant_id'])) {
            $message = 'Please select an option before adding to cart.';

            if ($request->header('HX-Request')) {
                return response($message, 422);
            }

            return back()->with('error', $message);
        }

        if (isset($validated['variant_id'])) {
            ProductVariant::where('product_id', $validated['product_id'])->findOrFail($validated['variant_id']);
        }

        try {
            $this->cartService->addItem(
                (int) $validated['product_id'],
                isset($validated['variant_id']) ? (int) $validated['variant_id'] : null,
                (int) $validated['quantity'],
            );
        } catch (CartException $exception) {
            if ($request->header('HX-Request')) {
                return response($exception->getMessage(), 422);
            }

            return back()->with('error', $exception->getMessage());
        }

        if ($request->header('HX-Request')) {
            if (strtolower((string) $request->header('HX-Reswap')) === 'none') {
                $price = $product->price;

                if (isset($validated['variant_id'])) {
                    $variant = ProductVariant::query()
                        ->where('product_id', $product->id)
                        ->find($validated['variant_id']);

                    if ($variant) {
                        $price = $variant->effectivePrice();
                    }
                }

                return response('', 204)->header('HX-Trigger', json_encode([
                    'showToast' => [
                        'type' => 'success',
                        'icon' => '✓',
                        'title' => $product->name,
                        'message' => 'Added to cart — '.MoneyHelper::format($price),
                    ],
                ]));
            }

            return $this->drawer();
        }

        return redirect()->route('cart.index')->with('success', 'Added to cart.');
    }

    public function update(Request $request, CartItem $cartItem)
    {
        return $this->updateItem($request, $cartItem);
    }

    public function updateItem(Request $request, CartItem $cartItem)
    {
        $this->authorizeCartItem($cartItem);
        $validated = $request->validate(['quantity' => 'required|integer|min:0|max:99']);

        try {
            $this->cartService->updateItem($cartItem->id, (int) $validated['quantity']);
        } catch (CartException $exception) {
            if ($request->header('HX-Request')) {
                return response($exception->getMessage(), 422);
            }

            return back()->with('error', $exception->getMessage());
        }

        if ($request->header('HX-Request')) {
            if ($this->isCartPageRequest($request)) {
                return $this->cartPageItemResponse($cartItem->id);
            }

            return $this->drawer();
        }

        return back();
    }

    public function destroy(CartItem $cartItem)
    {
        return $this->removeItem(request(), $cartItem);
    }

    public function removeItem(Request $request, CartItem $cartItem)
    {
        $this->authorizeCartItem($cartItem);
        $itemId = $cartItem->id;
        $this->cartService->removeItem($cartItem->id);

        if ($request->header('HX-Request')) {
            if ($this->isCartPageRequest($request)) {
                return $this->cartPageItemResponse($itemId);
            }

            return $this->drawer();
        }

        return redirect()->route('cart.index');
    }

    public function applyCoupon(Request $request)
    {
        $validated = $request->validate(['code' => 'required|string|max:64']);

        try {
            $this->cartService->applyCoupon($validated['code']);
        } catch (CartException $exception) {
            if ($request->header('HX-Request')) {
                $summary = $this->cartService->getCartSummary();

                return view('store.cart.drawer', [
                    'summary' => $summary,
                    'couponError' => $exception->getMessage(),
                ]);
            }

            return back()->with('error', $exception->getMessage());
        }

        if ($request->header('HX-Request')) {
            return view('store.cart.drawer', [
                'summary' => $this->cartService->getCartSummary(),
                'couponSuccess' => 'Coupon applied.',
            ]);
        }

        return back()->with('success', 'Coupon applied.');
    }

    public function removeCoupon(Request $request)
    {
        $this->cartService->removeCoupon();

        if ($request->header('HX-Request')) {
            return $this->drawer();
        }

        return back();
    }

    protected function authorizeCartItem(CartItem $item): void
    {
        abort_unless($item->cart_id === $this->cartService->getCart()->id, 403);
    }

    protected function isCartPageRequest(Request $request): bool
    {
        $currentUrl = (string) $request->header('HX-Current-URL', '');

        return str_contains($currentUrl, '/cart') && ! str_contains($currentUrl, '/cart/drawer');
    }

    protected function cartPageItemResponse(int $itemId)
    {
        $summary = $this->cartService->getCartSummary();

        if ($summary['item_count'] === 0) {
            return response('', 204)->header('HX-Redirect', route('cart.index'));
        }

        $item = collect($summary['items'])->firstWhere('id', $itemId);

        if ($item === null) {
            return view('store.cart.partials.line-item-removed', [
                'itemId' => $itemId,
                'summary' => $summary,
            ]);
        }

        return view('store.cart.partials.line-item-update', [
            'item' => $item,
            'summary' => $summary,
        ]);
    }
}
