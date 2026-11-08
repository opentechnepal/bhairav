<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\ProductSearchService;
use App\Support\ShopContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProductSearchController extends Controller
{
    public function suggest(Request $request, ShopContext $shopContext, ProductSearchService $searchService): Response
    {
        $q = trim((string) $request->get('q', ''));

        if (mb_strlen($q) < 2) {
            return response('');
        }

        $products = $searchService->suggest($shopContext->id(), $q);

        return response(view('components.products.search-suggestions', compact('products', 'q'))->render());
    }
}
