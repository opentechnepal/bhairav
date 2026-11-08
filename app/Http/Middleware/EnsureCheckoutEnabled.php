<?php

namespace App\Http\Middleware;

use App\Support\ShopContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCheckoutEnabled
{
    public function __construct(protected ShopContext $shopContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $shop = $this->shopContext->get();

        if ($shop && $shop->checkoutEnabled()) {
            return $next($request);
        }

        abort(404);
    }
}
