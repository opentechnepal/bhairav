<?php

namespace App\Observers;

use App\Models\ProductImage;
use App\Services\FileUploadService;

class ProductImageObserver
{
    public const MAX_WIDTH = 1200;

    public const MAX_HEIGHT = 1200;

    public function saved(ProductImage $image): void
    {
        if (! $image->wasChanged('path') || ! filled($image->path)) {
            return;
        }

        app(FileUploadService::class)->optimizeStoredPublicImage(
            (string) $image->path,
            self::MAX_WIDTH,
            self::MAX_HEIGHT,
        );
    }
}
