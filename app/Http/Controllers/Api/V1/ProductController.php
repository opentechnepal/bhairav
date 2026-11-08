<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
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
        $filters = [
            'category_slug' => $request->get('category_slug', $request->get('category')),
            'min_price' => $request->get('min_price'),
            'max_price' => $request->get('max_price'),
            'tag' => $request->get('tag'),
            'in_stock' => $request->boolean('in_stock'),
            'featured' => $request->boolean('featured'),
            'on_sale' => $request->boolean('on_sale'),
            'sort' => $request->get('sort', 'newest'),
        ];

        if ($request->filled('q')) {
            $result = $this->searchService->search($shopContext->id(), [
                'q' => $request->get('q'),
                'category' => $filters['category_slug'],
                'on_sale' => $filters['on_sale'],
                'sort' => $filters['sort'],
            ]);
            $query = $result->query;
            $this->products->applyCatalogFilters($query, $filters);
            $paginator = $query->paginate(15);
        } else {
            $paginator = $this->products->catalog($shopContext->id(), $filters, 15);
        }

        return ProductResource::collection($paginator);
    }

    public function featured(ShopContext $shopContext)
    {
        $products = $this->products->featured($shopContext->id(), (int) request('limit', 12));

        return ProductResource::collection($products);
    }

    public function show(string $slug, ShopContext $shopContext)
    {
        $product = $this->products->findBySlug($shopContext->id(), $slug);

        return new ProductResource($product);
    }
}
