<?php

namespace App\View\Composers;

use App\Models\Category;
use App\Support\ShopContext;
use Illuminate\View\View;

class CategoryNavComposer
{
    public function __construct(protected ShopContext $shopContext) {}

    public function compose(View $view): void
    {
        if (! $this->shopContext->resolved()) {
            return;
        }

        $view->with('navCategories', Category::query()
            ->where('shop_id', $this->shopContext->id())
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query
                ->where('is_active', true)
                ->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'image']));
    }
}
