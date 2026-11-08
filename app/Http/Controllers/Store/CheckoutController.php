<?php

namespace App\Http\Controllers\Store;

use App\Exceptions\CartException;
use App\Exceptions\OrderException;
use App\Helpers\SeoHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\StoreCheckoutAddressRequest;
use App\Models\Order;
use App\Payments\PaymentManager;
use App\Services\CartService;
use App\Services\OrderService;
use App\Support\PaymentGateways;
use App\Support\ShopContext;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cartService,
        protected OrderService $orderService,
        protected PaymentManager $payments,
    ) {}

    public function show(Request $request, ShopContext $shopContext)
    {
        $cart = $this->cartService->getCart();
        if ($cart->items()->count() === 0) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        return redirect()->route('checkout.address');
    }

    public function addressStep(Request $request, ShopContext $shopContext)
    {
        $cart = $this->cartService->getCart();
        if ($cart->items()->count() === 0) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        $addresses = $request->user()->addresses()->orderByDesc('is_default')->get();
        $provinces = json_decode(file_get_contents(resource_path('data/nepal-locations.json')), true);
        $locations = json_decode(file_get_contents(resource_path('data/nepal-municipalities.json')), true);
        $seo = SeoHelper::forNoIndex('Checkout — Address', route('checkout.address'));

        if ($request->query('mode') === 'form') {
            return view('checkout.partials.address-form', compact('provinces', 'locations'));
        }

        if ($request->header('HX-Request') && ! $request->query('full')) {
            return view('checkout.partials.address-list', compact('addresses'));
        }

        return view('checkout.address', compact('addresses', 'provinces', 'locations', 'seo'));
    }

    public function storeAddress(StoreCheckoutAddressRequest $request)
    {
        if ($request->filled('address_id')) {
            $address = $request->user()->addresses()->findOrFail($request->integer('address_id'));
            session(['checkout.address' => [
                'address_id' => $address->id,
                'province' => $address->province,
                'district' => $address->district,
            ]]);
        } else {
            $validated = $request->validated();
            session(['checkout.address' => array_merge($validated, [
                'email' => $request->user()->email,
            ])]);
        }

        return redirect()->route('checkout.review');
    }

    public function deliveryStep(ShopContext $shopContext, Request $request)
    {
        $shop = $shopContext->get()->load(['shippingZones', 'manualPaymentMethods']);
        $cart = $this->cartService->getCart();
        $province = $request->input('province', '');
        $district = $request->input('district', '');
        $shippingCost = $province && $district
            ? $this->orderService->shippingRateFor($shop, $province, $district)
            : (float) $shop->shipping_flat_rate;
        $summary = $this->cartService->getCartSummary($cart, $shippingCost);

        return view('checkout.partials.delivery', compact('summary', 'shippingCost'));
    }

    public function applyCoupon(Request $request, ShopContext $shopContext)
    {
        $validated = $request->validate(['code' => 'required|string|max:64']);

        try {
            $this->cartService->applyCoupon($validated['code']);
        } catch (CartException $exception) {
            if ($request->header('HX-Request')) {
                return view('checkout.partials.order-summary', [
                    'summary' => $this->summaryForCheckout($shopContext),
                    'couponError' => $exception->getMessage(),
                ]);
            }

            return back()->with('error', $exception->getMessage());
        }

        if ($request->header('HX-Request')) {
            return view('checkout.partials.order-summary', [
                'summary' => $this->summaryForCheckout($shopContext),
            ]);
        }

        return back()->with('success', 'Coupon applied.');
    }

    public function removeCoupon(Request $request, ShopContext $shopContext)
    {
        $this->cartService->removeCoupon();

        if ($request->header('HX-Request')) {
            return view('checkout.partials.order-summary', [
                'summary' => $this->summaryForCheckout($shopContext),
            ]);
        }

        return back();
    }

    protected function summaryForCheckout(ShopContext $shopContext): array
    {
        $shop = $shopContext->get()->load(['shippingZones', 'manualPaymentMethods']);
        $checkoutAddress = session('checkout.address', []);
        $province = $checkoutAddress['province'] ?? '';
        $district = $checkoutAddress['district'] ?? '';
        $shippingCost = $province && $district
            ? $this->orderService->shippingRateFor($shop, $province, $district)
            : (float) $shop->shipping_flat_rate;

        return $this->cartService->getCartSummary($this->cartService->getCart(), $shippingCost);
    }

    public function reviewStep(ShopContext $shopContext, Request $request)
    {
        $cart = $this->cartService->getCart();
        if ($cart->items()->count() === 0) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        $checkoutAddress = session('checkout.address');
        if (! $checkoutAddress) {
            return redirect()->route('checkout.address')->with('error', 'Please choose a shipping address.');
        }

        $shop = $shopContext->get()->load(['shippingZones', 'manualPaymentMethods']);
        $province = $checkoutAddress['province'] ?? '';
        $district = $checkoutAddress['district'] ?? '';
        $shippingCost = $province && $district
            ? $this->orderService->shippingRateFor($shop, $province, $district)
            : (float) $shop->shipping_flat_rate;
        $summary = $this->cartService->getCartSummary($cart, $shippingCost);
        $gateways = PaymentGateways::available($shop);
        $seo = SeoHelper::forNoIndex('Checkout — Review', route('checkout.review'));

        if ($request->header('HX-Request')) {
            return view('checkout.partials.review-summary', compact('summary', 'gateways', 'checkoutAddress'));
        }

        return view('checkout.review', compact('summary', 'gateways', 'checkoutAddress', 'shop', 'seo'));
    }

    public function store(Request $request, ShopContext $shopContext)
    {
        $shop = $shopContext->get();
        $gateways = PaymentGateways::available($shop);

        if ($gateways === []) {
            return back()->with('error', 'No payment methods are available.');
        }

        $checkoutAddress = session('checkout.address');
        if (! $checkoutAddress) {
            return redirect()->route('checkout.address')->with('error', 'Please choose a shipping address.');
        }

        $validated = $request->validate([
            'payment_method' => 'required|in:'.implode(',', array_merge($gateways, ['cash_on_delivery', 'bank_transfer', 'cod'])),
            'notes' => 'nullable|string|max:500',
        ]);

        $paymentMethod = $validated['payment_method'];

        if (! empty($checkoutAddress['address_id'])) {
            $checkoutData = [
                'shipping_address_id' => $checkoutAddress['address_id'],
                'payment_method' => $paymentMethod,
                'notes' => $validated['notes'] ?? null,
            ];
        } else {
            $checkoutData = array_merge($checkoutAddress, [
                'payment_method' => $paymentMethod,
                'notes' => $validated['notes'] ?? null,
            ]);
        }

        $cart = $this->cartService->getCart();

        try {
            $order = $this->orderService->createFromCart($cart, $checkoutData);
        } catch (OrderException $exception) {
            if ($request->header('HX-Request')) {
                return response($exception->getMessage(), 422);
            }

            return back()->with('error', $exception->getMessage())->withInput();
        }

        session()->forget('checkout.address');

        if (in_array($paymentMethod, ['cod', 'cash_on_delivery'], true)) {
            return redirect()->route('checkout.confirmation', $order)
                ->with('success', 'Order placed! Pay cash on delivery.');
        }

        if (in_array($paymentMethod, ['bank_transfer', 'manual'], true)) {
            return redirect()->route('orders.payment-instructions', $order)
                ->with('success', 'Order placed. Complete payment using the instructions below.');
        }

        $result = $this->payments->gateway($paymentMethod)->initiate($order);

        if ($result->type === 'instructions') {
            return redirect($result->redirectUrl)
                ->with('success', 'Order placed. Complete payment using the instructions below.');
        }

        if ($result->type === 'redirect') {
            return redirect()->away($result->redirectUrl);
        }

        return view('store.payments.esewa-form', [
            'action' => $result->redirectUrl,
            'fields' => $result->formFields,
        ]);
    }

    public function confirmation(Order $order)
    {
        if (! $order->belongsToUser(auth()->user())) {
            abort(403);
        }

        $order->load(['items', 'statusHistory']);
        $seo = SeoHelper::forNoIndex('Order confirmed', route('checkout.confirmation', $order));

        return view('checkout.confirmation', compact('order', 'seo'));
    }
}
