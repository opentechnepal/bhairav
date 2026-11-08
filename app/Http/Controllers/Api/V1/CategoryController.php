<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Repositories\ProductRepository;
use App\Services\CatalogCacheService;
use App\Support\ShopContext;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(
        protected ProductRepository $products,
    ) {}

    public function index(ShopContext $shopContext, CatalogCacheService $catalogCache)
    {
        $shopId = $shopContext->id();

        $payload = $catalogCache->rememberApiCategories($shopId, function () use ($shopId) {
            $categories = Category::query()
                ->where('shop_id', $shopId)
                ->where('is_active', true)
                ->whereNull('parent_id')
                ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
                ->orderBy('sort_order')
                ->get();

            return CategoryResource::collection($categories)->resolve();
        });

        return response()->json(['data' => $payload]);
    }

    public function products(string $slug, Request $request, ShopContext $shopContext)
    {
        $category = Category::query()
            ->where('shop_id', $shopContext->id())
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $paginator = $this->products->byCategory($category, [
            'min_price' => $request->get('min_price'),
            'max_price' => $request->get('max_price'),
            'tag' => $request->get('tag'),
            'in_stock' => $request->boolean('in_stock'),
            'sort' => $request->get('sort', 'newest'),
        ], 15);

        return ProductResource::collection($paginator);
    }
}
