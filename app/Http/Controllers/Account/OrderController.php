<?php

namespace App\Http\Controllers\Account;

use App\Exceptions\OrderException;
use App\Helpers\SeoHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelOrderRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = trim((string) $request->get('q', ''));

        /** @var User $user */
        $user = Auth::user();

        $orders = $user->orders()
            ->with(['items.product.images'])
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($q) use ($query) {
                    $q->where('order_number', 'like', "%{$query}%")
                        ->orWhere('customer_name', 'like', "%{$query}%")
                        ->orWhereHas('items', fn ($items) => $items->where('product_name', 'like', "%{$query}%"));
                });
            })
            ->latest()
            ->paginate(10);

        $seo = SeoHelper::forNoIndex('My orders', route('account.orders.index'));

        if ($request->header('HX-Request')) {
            return view('account.orders.partials.list', compact('orders'));
        }

        return view('account.orders.index', compact('orders', 'seo', 'query'));
    }

    public function show(Order $order)
    {
        abort_unless($order->user_id === Auth::id(), 403);

        $order->load(['items.product.images', 'statusHistory']);

        $seo = SeoHelper::forNoIndex(
            $order->itemsSummary().' · '.$order->order_number,
            route('account.orders.show', $order),
        );

        return view('account.orders.show', compact('order', 'seo'));
    }

    public function cancel(CancelOrderRequest $request, Order $order, OrderService $orderService)
    {
        try {
            $orderService->cancelByCustomer($order, $request->cancellationNote());
        } catch (OrderException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('account.orders.show', $order)
            ->with('success', 'Your order has been cancelled.');
    }
}
