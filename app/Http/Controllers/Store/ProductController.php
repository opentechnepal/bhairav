<?php

namespace App\Http\Controllers\Store;

use App\Helpers\SeoHelper;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Tag;
use App\Repositories\ProductRepository;
use App\Services\ProductSearchService;
use App\Support\ShopContext;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        protected ProductRepository $products,
        protected ProductSearchService $searchService,
    ) {}

    public function index(Request $request, ShopContext $shopContext)
    {
        $shop = $shopContext->get();
        $onSale = $request->boolean('on_sale');
        $filters = [
            'category_slug' => $request->get('category'),
            'min_price' => $request->get('min_price'),
            'max_price' => $request->get('max_price'),
            'tag' => $request->get('tag'),
            'in_stock' => $request->boolean('in_stock'),
            'on_sale' => $onSale,
            'sort' => $request->get('sort', 'newest'),
        ];

        $searchMode = 'none';

        if ($request->filled('q')) {
            $result = $this->searchService->search($shopContext->id(), [
                'q' => $request->get('q'),
                'category' => $request->get('category'),
                'on_sale' => $onSale,
                'sort' => $request->get('sort', 'newest'),
            ]);
            $products = $result->query->paginate(15);
            $searchMode = $result->mode;
            $search = $result->search;
        } else {
            $products = $this->products->catalog($shopContext->id(), $filters, 15);
            $search = trim((string) $request->get('q', ''));
        }

        $sort = $request->get('sort', 'newest');
        $sortLabels = [
            'newest' => 'Newest',
            'price_asc' => 'Price: low to high',
            'price_desc' => 'Price: high to low',
            'popular' => 'Popular',
        ];
        $activeCategory = $request->get('category')
            ? Category::where('shop_id', $shopContext->id())->where('slug', $request->get('category'))->first()
            : null;

        $activeFilterCount = collect([
            $search !== '' ? 1 : 0,
            $activeCategory !== null ? 1 : 0,
            $request->filled('tag') ? 1 : 0,
            $request->filled('min_price') || $request->filled('max_price') ? 1 : 0,
            $request->boolean('in_stock') ? 1 : 0,
            $onSale ? 1 : 0,
            $sort !== 'newest' ? 1 : 0,
        ])->sum();

        $queryParams = fn (array $overrides = []) => array_filter(array_merge(
            $request->only('q', 'category', 'sort', 'tag', 'min_price', 'max_price', 'in_stock'),
            $onSale ? ['on_sale' => 1] : [],
            $overrides,
        ), fn ($value) => $value !== null && $value !== '' && $value !== false);

        if ($request->header('HX-Request')) {
            return view('shop.partials.catalog-body', $this->catalogPartialViewData(
                $request,
                $shopContext,
                $products,
                $search,
                $searchMode,
                $sort,
                $sortLabels,
                $activeFilterCount,
                $onSale,
                $queryParams,
            ));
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

        // Parent tiles should count everything in their subcategories too.
        $categories->each(function (Category $category) {
            $category->setAttribute(
                'products_count',
                (int) $category->products_count + (int) $category->children->sum('products_count'),
            );
        });

        $tags = Tag::query()
            ->where('shop_id', $shopContext->id())
            ->orderBy('name')
            ->get();

        $priceBounds = Product::query()
            ->where('shop_id', $shopContext->id())
            ->where('is_active', true)
            ->selectRaw('MIN(price) as min_price, MAX(price) as max_price')
            ->first();

        $seo = SeoHelper::forProductIndex($shop, $activeCategory);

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
            'searchMode',
            'sort',
            'sortLabels',
            'activeFilterCount',
            'onSale',
            'queryParams',
        ));
    }

    public function show(string $slug, ShopContext $shopContext)
    {
        $product = $this->products->findBySlug($shopContext->id(), $slug);
        $shop = $shopContext->get();
        $seo = SeoHelper::forProduct($product, $shop);

        $related = $this->products->related($product, 4);

        $attributeGroups = $product->variants
            ->flatMap(fn ($variant) => $variant->attributeValues)
            ->unique('id')
            ->groupBy(fn ($value) => $value->attribute->name)
            ->map(fn ($values, $name) => [
                'name' => $name,
                'values' => $values->unique('value')->values(),
            ])
            ->values();

        return view('shop.show', compact('product', 'seo', 'shop', 'attributeGroups', 'related'));
    }

    public function variantInfo(string $slug, Request $request, ShopContext $shopContext)
    {
        $product = $this->products->findBySlug($shopContext->id(), $slug);

        $variant = ProductVariant::query()
            ->where('product_id', $product->id)
            ->where('id', $request->integer('variant_id'))
            ->where('is_active', true)
            ->firstOrFail();

        return view('shop.partials.variant-info', compact('product', 'variant'));
    }

    /** @return array<string, mixed> */
    protected function catalogPartialViewData(
        Request $request,
        ShopContext $shopContext,
        $products,
        string $search,
        string $searchMode,
        string $sort,
        array $sortLabels,
        int $activeFilterCount,
        bool $onSale,
        callable $queryParams,
    ): array {
        $activeCategory = $request->filled('category')
            ? Category::query()
                ->where('shop_id', $shopContext->id())
                ->where('slug', $request->get('category'))
                ->first()
            : null;

        $tags = $request->filled('tag')
            ? Tag::query()
                ->where('shop_id', $shopContext->id())
                ->where('slug', $request->get('tag'))
                ->get()
            : collect();

        $priceBounds = ($request->filled('min_price') || $request->filled('max_price'))
            ? Product::query()
                ->where('shop_id', $shopContext->id())
                ->where('is_active', true)
                ->selectRaw('MIN(price) as min_price, MAX(price) as max_price')
                ->first()
            : null;

        return compact(
            'products',
            'tags',
            'priceBounds',
            'activeCategory',
            'search',
            'searchMode',
            'sort',
            'sortLabels',
            'activeFilterCount',
            'onSale',
            'queryParams',
        );
    }
}
