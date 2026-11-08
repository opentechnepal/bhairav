<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'image' => $this->imageUrl(),
            'parent_id' => $this->parent_id,
            'sort_order' => (int) $this->sort_order,
            'children' => CategoryResource::collection($this->whenLoaded('children')),
            'meta' => [
                'title' => $this->meta_title ?? $this->name,
                'description' => $this->meta_description,
            ],
        ];
    }
}
