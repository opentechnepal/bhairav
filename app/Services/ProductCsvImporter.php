<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Support\Str;

class ProductCsvImporter
{
    /**
     * @return array{created: int, updated: int, skipped: int, errors: list<string>}
     */
    public function import(Shop $shop, string $csvPath): array
    {
        $handle = fopen($csvPath, 'r');

        if ($handle === false) {
            return ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => ['Could not read CSV file.']];
        }

        $header = fgetcsv($handle);

        if ($header === false) {
            fclose($handle);

            return ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => ['CSV is empty.']];
        }

        $columns = $this->normalizeHeader($header);
        $required = ['name', 'price'];

        foreach ($required as $column) {
            if (! in_array($column, $columns, true)) {
                fclose($handle);

                return ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => ["Missing required column: {$column}"]];
            }
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $line = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $line++;

            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $data = $this->mapRow($columns, $row);

            if (! filled($data['name'] ?? null)) {
                $skipped++;
                $errors[] = "Line {$line}: name is required.";

                continue;
            }

            if (! is_numeric($data['price'] ?? null)) {
                $skipped++;
                $errors[] = "Line {$line}: invalid price.";

                continue;
            }

            try {
                $categoryId = $this->resolveCategoryId($shop, $data['category'] ?? null);
                $slug = filled($data['slug'] ?? null)
                    ? Str::slug($data['slug'])
                    : Str::slug($data['name']);

                $product = Product::query()
                    ->where('shop_id', $shop->id)
                    ->where(function ($query) use ($slug, $data) {
                        $query->where('slug', $slug);

                        if (filled($data['sku'] ?? null)) {
                            $query->orWhere('sku', $data['sku']);
                        }
                    })
                    ->first();

                $attributes = [
                    'shop_id' => $shop->id,
                    'category_id' => $categoryId,
                    'name' => $data['name'],
                    'slug' => $slug,
                    'description' => $data['description'] ?? null,
                    'price' => (float) $data['price'],
                    'compare_price' => filled($data['compare_price'] ?? $data['compare_at_price'] ?? null)
                        ? (float) ($data['compare_price'] ?? $data['compare_at_price'])
                        : null,
                    'stock_quantity' => (int) ($data['stock_quantity'] ?? $data['stock'] ?? 0),
                    'sku' => $data['sku'] ?? null,
                    'is_active' => $this->parseBool($data['is_active'] ?? '1'),
                    'is_featured' => $this->parseBool($data['is_featured'] ?? '0'),
                ];

                if ($product) {
                    $product->update($attributes);
                    $updated++;
                } else {
                    Product::create($attributes);
                    $created++;
                }
            } catch (\Throwable $e) {
                $skipped++;
                $errors[] = "Line {$line}: {$e->getMessage()}";
            }
        }

        fclose($handle);

        return compact('created', 'updated', 'skipped', 'errors');
    }

    /** @param  list<string|null>  $header */
    private function normalizeHeader(array $header): array
    {
        return array_map(
            fn (?string $col) => Str::slug(trim((string) $col), '_'),
            $header,
        );
    }

    /** @param  list<string>  $columns
     * @param  list<string|null>  $row
     * @return array<string, string|null>
     */
    private function mapRow(array $columns, array $row): array
    {
        $data = [];

        foreach ($columns as $index => $column) {
            $data[$column] = isset($row[$index]) ? trim((string) $row[$index]) : null;
        }

        return $data;
    }

    /** @param  list<string|null>  $row */
    private function rowIsEmpty(array $row): bool
    {
        return collect($row)->filter(fn ($v) => filled(trim((string) $v)))->isEmpty();
    }

    private function resolveCategoryId(Shop $shop, ?string $categoryName): ?int
    {
        if (! filled($categoryName)) {
            return null;
        }

        $slug = Str::slug($categoryName);

        $category = Category::query()
            ->where('shop_id', $shop->id)
            ->where(function ($query) use ($slug, $categoryName) {
                $query->where('slug', $slug)->orWhere('name', $categoryName);
            })
            ->first();

        if ($category) {
            return $category->id;
        }

        return Category::create([
            'shop_id' => $shop->id,
            'name' => $categoryName,
            'slug' => $slug,
            'is_active' => true,
        ])->id;
    }

    private function parseBool(string $value): bool
    {
        return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'y'], true);
    }
}
