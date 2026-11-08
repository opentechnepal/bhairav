<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\ShopPage;
use App\Support\ShopContext;
use Illuminate\View\View;

class ShopPageController extends Controller
{
    public function show(string $slug): View
    {
        $shopId = app(ShopContext::class)->id();

        $page = ShopPage::query()
            ->where('shop_id', $shopId)
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return view('store.pages.show', compact('page'));
    }
}
