<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProductSearchService
{
    private const STOP_WORDS = ['the', 'a', 'an'];

    private const FUZZY_THRESHOLD = 55;

    private const FUZZY_PRODUCT_CAP = 500;

    public function search(int $shopId, array $params): ProductSearchResult
    {
        $search = $this->normalize($params['q'] ?? '');
        $category = $params['category'] ?? null;
        $onSale = (bool) ($params['on_sale'] ?? false);
        $sort = $params['sort'] ?? 'newest';

        $query = $this->baseQuery($shopId, $category, $onSale);

        if ($search === '') {
            $this->applySort($query, $sort);

            return new ProductSearchResult($query, 'none', '');
        }

        $tokens = $this->tokenize($search);
        $strictQuery = $this->baseQuery($shopId, $category, $onSale);
        $this->applyStrictSearch($strictQuery, $tokens);

        if ($strictQuery->clone()->limit(1)->exists()) {
            $this->applyRelevanceOrder($strictQuery, $search);
            $this->applySort($strictQuery, $sort, layered: true);

            return new ProductSearchResult($strictQuery, 'strict', $search);
        }

        $fuzzyIds = $this->fuzzySearch($shopId, $search, $tokens, $category, $onSale);
        $fuzzyQuery = $this->baseQuery($shopId, $category, $onSale);

        if ($fuzzyIds === []) {
            $fuzzyQuery->whereRaw('0 = 1');

            return new ProductSearchResult($fuzzyQuery, 'fuzzy', $search);
        }

        $didYouMean = $this->findDidYouMean($shopId, $search, $fuzzyIds);
        $fuzzyQuery->whereIn('id', $fuzzyIds);
        $this->orderByIds($fuzzyQuery, $fuzzyIds);

        return new ProductSearchResult($fuzzyQuery, 'fuzzy', $search, $didYouMean);
    }

    public function suggest(int $shopId, string $q, int $limit = 6): Collection
    {
        $result = $this->search($shopId, ['q' => $q]);

        return $result->query->with('images')->limit($limit)->get();
    }

    private function baseQuery(int $shopId, ?string $category, bool $onSale): Builder
    {
        $query = Product::query()
            ->where('shop_id', $shopId)
            ->where('is_active', true)
            ->with(['images', 'category']);

        if ($category) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $category));
        }

        if ($onSale) {
            $query->onSale();
        }

        return $query;
    }

    private function normalize(?string $q): string
    {
        $q = trim((string) $q);
        $q = preg_replace('/\s+/u', ' ', $q) ?? '';
        $q = preg_replace('/[^\p{L}\p{N}\s\-\.]/u', '', $q) ?? '';

        return trim($q);
    }

    /**
     * @return list<string>
     */
    private function tokenize(string $search): array
    {
        $tokens = preg_split('/\s+/u', mb_strtolower($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter($tokens, function (string $token) {
            if (mb_strlen($token) < 2) {
                return false;
            }

            return ! in_array($token, self::STOP_WORDS, true);
        }));
    }

    /**
     * @param  list<string>  $tokens
     */
    private function applyStrictSearch(Builder $query, array $tokens): void
    {
        foreach ($tokens as $token) {
            $like = '%'.$token.'%';
            $query->where(function (Builder $inner) use ($like) {
                $inner->where('name', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhereHas('category', fn (Builder $cat) => $cat->where('name', 'like', $like));
            });
        }
    }

    private function applyRelevanceOrder(Builder $query, string $search): void
    {
        $searchLower = mb_strtolower($search);
        $tokens = $this->tokenize($search);

        $allTokensInName = '2';
        if ($tokens !== []) {
            $conditions = collect($tokens)
                ->map(fn (string $token) => "LOWER(name) LIKE '%".addslashes($token)."%'")
                ->implode(' AND ');
            $allTokensInName = "CASE WHEN ({$conditions}) THEN 1 ELSE 2 END";
        }

        $query->orderByRaw(
            "CASE
                WHEN LOWER(name) = ? THEN 0
                WHEN LOWER(name) LIKE ? THEN 1
                ELSE {$allTokensInName}
            END",
            [$searchLower, $searchLower.'%']
        );
    }

    private function applySort(Builder $query, string $sort, bool $layered = false): void
    {
        $direction = match ($sort) {
            'price_asc' => ['price', 'asc'],
            'price_desc' => ['price', 'desc'],
            'name' => ['name', 'asc'],
            default => ['created_at', 'desc'],
        };

        if ($layered) {
            $query->orderBy($direction[0], $direction[1]);
        } else {
            $query->reorder()->orderBy($direction[0], $direction[1]);
        }
    }

    /**
     * @param  list<string>  $tokens
     * @return list<int>
     */
    private function fuzzySearch(
        int $shopId,
        string $search,
        array $tokens,
        ?string $category,
        bool $onSale,
    ): array {
        $query = Product::query()
            ->where('shop_id', $shopId)
            ->where('is_active', true)
            ->select(['id', 'name']);

        if ($category) {
            $query->whereHas('category', fn (Builder $q) => $q->where('slug', $category));
        }

        if ($onSale) {
            $query->onSale();
        }

        $products = $query->limit(self::FUZZY_PRODUCT_CAP)->get();
        $searchLower = mb_strtolower($search);
        $scores = [];

        foreach ($products as $product) {
            $nameLower = mb_strtolower($product->name);
            $score = $this->similarityScore($searchLower, $nameLower);

            foreach ($tokens as $token) {
                $score = max($score, $this->similarityScore($token, $nameLower));
            }

            if ($score >= self::FUZZY_THRESHOLD) {
                $scores[$product->id] = $score;
            }
        }

        arsort($scores);

        return array_map('intval', array_keys($scores));
    }

    private function similarityScore(string $needle, string $haystack): float
    {
        if ($needle === '' || $haystack === '') {
            return 0;
        }

        $best = $this->scorePair($needle, $haystack);

        foreach (preg_split('/\s+/u', $haystack) ?: [] as $word) {
            if ($word === '') {
                continue;
            }

            $best = max($best, $this->scorePair($needle, $word));
        }

        return $best;
    }

    private function scorePair(string $needle, string $haystack): float
    {
        if (strlen($needle) <= 255 && strlen($haystack) <= 255) {
            $maxLen = max(strlen($needle), strlen($haystack));
            if ($maxLen > 0) {
                $distance = levenshtein($needle, $haystack);
                if ($distance <= 2) {
                    return max(0, (1 - $distance / $maxLen) * 100);
                }
            }
        }

        similar_text($needle, $haystack, $percent);

        return $percent;
    }

    /**
     * @param  list<int>  $fuzzyIds
     */
    private function findDidYouMean(int $shopId, string $search, array $fuzzyIds): ?string
    {
        $product = Product::query()
            ->where('shop_id', $shopId)
            ->whereIn('id', array_slice($fuzzyIds, 0, 1))
            ->value('name');

        return $product;
    }

    /**
     * @param  list<int>  $ids
     */
    private function orderByIds(Builder $query, array $ids): void
    {
        if ($ids === []) {
            return;
        }

        $cases = [];
        $bindings = [];

        foreach ($ids as $index => $id) {
            $cases[] = 'WHEN id = ? THEN '.$index;
            $bindings[] = $id;
        }

        $query->orderByRaw('CASE '.implode(' ', $cases).' END', $bindings);
    }
}
