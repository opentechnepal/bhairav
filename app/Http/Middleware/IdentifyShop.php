<?php

namespace App\Http\Middleware;

use App\Support\ShopContext;
use App\Support\ShopResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the active shop from the request host (custom domain) or default slug.
 */
class IdentifyShop
{
    public function __construct(
        protected ShopContext $shopContext,
        protected ShopResolver $shopResolver,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $shop = $this->shopResolver->resolveFromRequest($request);

        $this->shopContext->set($shop);
        view()->share('shop', $shop);

        return $next($request);
    }
}
