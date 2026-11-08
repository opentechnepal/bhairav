<?php

namespace App\Http\Controllers\Store;

use App\Helpers\SeoHelper;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Tag;
use App\Repositories\ProductRepository;
use App\Services\SettingService;
use App\Support\ShopContext;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function __construct(
        protected ProductRepository $products,
    ) {}

    public function index(Request $request, ShopContext $shopContext)
    {
        $shop = $shopContext->get();
        $filters = [
            'category_slug' => $request->get('category'),
            'min_price' => $request->get('min_price'),
            'max_price' => $request->get('max_price'),
            'tag' => $request->get('tag'),
            'in_stock' => $request->boolean('in_stock'),
            'sort' => $request->get('sort', 'newest'),
        ];

        if ($request->filled('q')) {
            $products = $this->products->search($shopContext->id(), $request->get('q'), 15);
        } else {
            $products = $this->products->catalog($shopContext->id(), $filters, 15);
        }

        $categories = Category::query()
            ->where('shop_id', $shopContext->id())
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->with([
                'children' => fn ($q) => $q
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->withCount(['products' => fn ($p) => $p->where('is_active', true)]),
            ])
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        $tags = Tag::query()
            ->where('shop_id', $shopContext->id())
            ->orderBy('name')
            ->get();

        $priceBounds = Product::query()
            ->where('shop_id', $shopContext->id())
            ->where('is_active', true)
            ->selectRaw('MIN(price) as min_price, MAX(price) as max_price')
            ->first();

        $activeCategory = $request->get('category')
            ? Category::where('shop_id', $shopContext->id())->where('slug', $request->get('category'))->first()
            : null;

        $seo = SeoHelper::forProductIndex($shop, $activeCategory);

        $search = trim((string) $request->get('q', ''));
        $sort = $request->get('sort', 'newest');
        $sortLabels = [
            'newest' => 'Newest',
            'price_asc' => 'Price: low to high',
            'price_desc' => 'Price: high to low',
            'popular' => 'Popular',
        ];
        $activeFilterCount = collect([
            $search !== '' ? 1 : 0,
            $activeCategory ? 1 : 0,
            $request->filled('tag') ? 1 : 0,
            $request->filled('min_price') || $request->filled('max_price') ? 1 : 0,
            $request->boolean('in_stock') ? 1 : 0,
            $sort !== 'newest' ? 1 : 0,
        ])->sum();

        $queryParams = fn (array $overrides = []) => array_filter(array_merge(
            $request->only('q', 'category', 'sort', 'tag', 'min_price', 'max_price', 'in_stock'),
            $overrides,
        ), fn ($value) => $value !== null && $value !== '' && $value !== false);

        if ($request->header('HX-Request')) {
            if ($request->header('HX-Target') === 'product-grid') {
                return view('shop.partials.product-grid', compact('products', 'queryParams'));
            }

            return view('shop.partials.catalog-body', compact(
                'products',
                'tags',
                'priceBounds',
                'activeCategory',
                'search',
                'sort',
                'sortLabels',
                'activeFilterCount',
                'queryParams',
            ));
        }

        return view('shop.index', compact(
            'products',
            'categories',
            'tags',
            'filters',
            'priceBounds',
            'activeCategory',
            'seo',
            'shop',
            'search',
            'sort',
            'sortLabels',
            'activeFilterCount',
            'queryParams',
        ));
    }

    public function show(string $slug, ShopContext $shopContext)
    {
        $product = $this->products->findBySlug($shopContext->id(), $slug);
        $shop = $shopContext->get();
        $seo = SeoHelper::forProduct($product, $shop);
        $settings = SettingService::forShop($shop);

        $attributeGroups = $product->variants
            ->flatMap(fn ($variant) => $variant->attributeValues)
            ->unique('id')
            ->groupBy(fn ($value) => $value->attribute->name)
            ->map(fn ($values, $name) => [
                'name' => $name,
                'values' => $values->unique('value')->values(),
            ])
            ->values();

        $relatedProducts = $this->products->related($product, 4);

        return view('shop.show', compact(
            'product',
            'seo',
            'shop',
            'settings',
            'attributeGroups',
            'relatedProducts',
        ));
    }

    public function variantPrice(string $slug, Request $request, ShopContext $shopContext)
    {
        $product = $this->products->findBySlug($shopContext->id(), $slug);

        $variant = $this->resolveVariant($product, $request);

        return view('shop.partials.variant-info', compact('product', 'variant'));
    }

    public function tab(string $slug, string $tab, ShopContext $shopContext)
    {
        $product = $this->products->findBySlug($shopContext->id(), $slug);
        $shop = $shopContext->get();
        $settings = SettingService::forShop($shop);

        return match ($tab) {
            'description' => view('shop.partials.tabs.description', compact('product')),
            'reviews' => view('shop.partials.tabs.reviews', compact('product')),
            'shipping' => view('shop.partials.tabs.shipping', compact('shop', 'settings')),
            default => abort(404),
        };
    }

    protected function resolveVariant(Product $product, Request $request): ProductVariant
    {
        if ($request->filled('variant_id')) {
            return ProductVariant::query()
                ->where('product_id', $product->id)
                ->where('id', $request->integer('variant_id'))
                ->where('is_active', true)
                ->firstOrFail();
        }

        $attrIds = collect(explode(',', (string) $request->get('attrs', '')))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();

        if ($attrIds === []) {
            abort(404);
        }

        $variant = $product->variants->first(function (ProductVariant $variant) use ($attrIds) {
            $variantAttrs = $variant->attributeValues->pluck('id')->sort()->values()->all();

            return $variantAttrs === $attrIds;
        });

        if (! $variant) {
            abort(404);
        }

        return $variant;
    }
}
