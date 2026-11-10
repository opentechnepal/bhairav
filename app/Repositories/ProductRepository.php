<?php

namespace App\Repositories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ProductRepository
{
    public function featured(int $shopId, int $limit = 12): Collection
    {
        return Product::query()
            ->where('shop_id', $shopId)
            ->active()
            ->where('is_featured', true)
            ->withCount('variants')
            ->with($this->catalogRelations())
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    public function byCategory(Category $category, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->baseCatalogQuery($category->shop_id)
            ->whereIn('category_id', $this->idsWithDescendants($category));

        $this->applyFilters($query, $filters);
        $this->applySort($query, $filters['sort'] ?? 'newest');

        return $query->paginate($perPage);
    }

    public function catalog(int $shopId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->baseCatalogQuery($shopId);

        if (! empty($filters['category_slug'])) {
            $category = Category::query()
                ->where('shop_id', $shopId)
                ->where('slug', $filters['category_slug'])
                ->first();

            if ($category) {
                $query->whereIn('category_id', $this->idsWithDescendants($category));
            } else {
                $query->whereHas('category', fn (Builder $q) => $q->where('slug', $filters['category_slug']));
            }
        }

        $this->applyFilters($query, $filters);
        $this->applySort($query, $filters['sort'] ?? 'newest');

        return $query->paginate($perPage);
    }

    public function search(int $shopId, string $query, int $perPage = 15): LengthAwarePaginator
    {
        $normalized = trim($query);

        $builder = $this->baseCatalogQuery($shopId);

        if ($normalized === '') {
            return $builder->orderByDesc('created_at')->paginate($perPage);
        }

        if (DB::connection()->getDriverName() === 'mysql') {
            $builder->whereFullText(['name', 'description', 'sku'], $normalized);
        } else {
            $like = '%'.$normalized.'%';
            $builder->where(function (Builder $q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('sku', 'like', $like);
            });
        }

        return $builder->orderByDesc('created_at')->paginate($perPage);
    }

    public function related(Product $product, int $limit = 8): Collection
    {
        return Product::query()
            ->where('shop_id', $product->shop_id)
            ->active()
            ->where('id', '!=', $product->id)
            ->when($product->category_id, fn (Builder $q) => $q->where('category_id', $product->category_id))
            ->withCount('variants')
            ->with($this->catalogRelations())
            ->inRandomOrder()
            ->limit($limit)
            ->get();
    }

    public function findBySlug(int $shopId, string $slug): Product
    {
        return Product::query()
            ->where('shop_id', $shopId)
            ->where('slug', $slug)
            ->active()
            ->with([
                'images' => fn ($q) => $q->orderByDesc('is_primary')->orderBy('sort_order'),
                'variants' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
                'variants.attributeValues.attribute',
                'category',
                'tags',
            ])
            ->firstOrFail();
    }

    protected function baseCatalogQuery(int $shopId): Builder
    {
        return Product::query()
            ->where('shop_id', $shopId)
            ->active()
            ->withCount('variants')
            ->with($this->catalogRelations());
    }

    /** @return array<int|string, mixed> */
    protected function catalogRelations(): array
    {
        return [
            'images' => fn ($q) => $q->orderByDesc('is_primary')->orderBy('sort_order'),
            'variants' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
            'category',
            'tags',
        ];
    }

    public function applyCatalogFilters(Builder $query, array $filters): void
    {
        $this->applyFilters($query, $filters);
    }

    /** @return list<int> */
    protected function idsWithDescendants(Category $category): array
    {
        $ids = [$category->id];

        $children = $category->relationLoaded('children')
            ? $category->children
            : $category->children()->where('is_active', true)->get();

        foreach ($children as $child) {
            $ids = array_merge($ids, $this->idsWithDescendants($child));
        }

        return $ids;
    }

    protected function applyFilters(Builder $query, array $filters): void
    {
        if (isset($filters['min_price'])) {
            $query->where('price', '>=', (float) $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('price', '<=', (float) $filters['max_price']);
        }

        if (! empty($filters['tag'])) {
            $query->whereHas('tags', fn (Builder $q) => $q->where('slug', $filters['tag']));
        }

        if (filter_var($filters['in_stock'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $query->where(function (Builder $q) {
                $q->where('track_stock', false)
                    ->orWhere('stock_quantity', '>', 0);
            });
        }

        if (filter_var($filters['featured'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $query->where('is_featured', true);
        }

        if (filter_var($filters['on_sale'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $query->onSale();
        }
    }

    protected function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'popular' => $query
                ->withCount('orderItems')
                ->orderByDesc('order_items_count')
                ->orderByDesc('created_at'),
            default => $query->orderByDesc('created_at'),
        };
    }
}
