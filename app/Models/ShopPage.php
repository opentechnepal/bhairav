<?php

namespace App\Models;

use App\Support\RichTextSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopPage extends Model
{
    protected static function booted(): void
    {
        static::saving(function (ShopPage $page): void {
            if ($page->isDirty('body')) {
                $page->body = RichTextSanitizer::clean($page->body);
            }
        });
    }

    protected $fillable = [
        'shop_id', 'slug', 'title', 'body', 'is_published', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
