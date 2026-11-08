<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $primary = $this->primaryImage();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'short_description' => $this->short_description,
            'sku' => $this->sku,
            'price' => (float) $this->price,
            'compare_price' => $this->compare_price ? (float) $this->compare_price : null,
            'discount_percentage' => $this->discountPercentage(),
            'in_stock' => $this->inStock(),
            'stock_quantity' => $this->when($this->track_stock, (int) $this->stock_quantity),
            'is_featured' => $this->is_featured,
            'primary_image' => $primary ? [
                'url' => $primary->url(),
                'alt' => $primary->alt_text ?? $this->name,
            ] : [
                'url' => $this->imageUrl(),
                'alt' => $this->name,
            ],
            'images' => $this->whenLoaded('images', fn () => $this->images
                ->sortByDesc('is_primary')
                ->sortBy('sort_order')
                ->values()
                ->map(fn ($image) => [
                    'url' => $image->url(),
                    'alt' => $image->alt_text ?? $this->name,
                    'sort_order' => (int) $image->sort_order,
                ])),
            'category' => $this->whenLoaded('category', fn () => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ] : null),
            'tags' => $this->whenLoaded('tags', fn () => $this->tags->map(fn ($tag) => [
                'name' => $tag->name,
                'slug' => $tag->slug,
            ])),
            'variants' => $this->whenLoaded('variants', fn () => $this->variants->map(fn ($variant) => [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'name' => $variant->name,
                'price' => (float) $variant->finalPrice(),
                'price_modifier' => (float) $variant->price_modifier,
                'final_price' => (float) $variant->finalPrice(),
                'in_stock' => $variant->inStock(),
                'attributes' => $variant->relationLoaded('attributeValues')
                    ? $variant->attributeValues->map(fn ($value) => [
                        'name' => $value->attribute->name,
                        'value' => $value->value,
                    ])
                    : [['name' => 'Option', 'value' => $variant->name]],
            ])),
            'meta' => [
                'title' => $this->meta_title ?? $this->name,
                'description' => $this->meta_description ?? $this->short_description ?? $this->description,
            ],
        ];
    }
}
