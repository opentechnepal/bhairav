<?php

namespace App\Services;

use App\Models\Shop;
use Illuminate\Support\Facades\Storage;

class ShopBrandingService
{
    /** @var array<string, array{max_width: int, max_height: int, label: string, recommend: string}> */
    public const IMAGE_SPECS = [
        'logo_path' => [
            'max_width' => 400,
            'max_height' => 160,
            'label' => 'Logo',
            'recommend' => 'Recommended 280×80 px (wide). PNG with transparent background works best.',
        ],
        'favicon_path' => [
            'max_width' => 128,
            'max_height' => 128,
            'label' => 'Favicon',
            'recommend' => 'Recommended 64×64 px (square). Used in browser tabs.',
        ],
        'hero_image_path' => [
            'max_width' => 1920,
            'max_height' => 900,
            'label' => 'Homepage hero',
            'recommend' => 'Recommended 1600×600 px (wide banner). Keep important content centered.',
        ],
    ];

    public function __construct(protected FileUploadService $files) {}

    public function optimizeBrandingImages(Shop $shop): void
    {
        $updates = [];

        foreach (self::IMAGE_SPECS as $field => $spec) {
            $path = $shop->{$field};

            if (! filled($path)) {
                continue;
            }

            $normalized = $this->files->optimizeStoredPublicImage(
                (string) $path,
                $spec['max_width'],
                $spec['max_height'],
            );

            if ($normalized !== null && $normalized !== $path) {
                $updates[$field] = $normalized;
            }
        }

        if ($updates !== []) {
            $shop->update($updates);
        }
    }

    /** @return array{width: int|null, height: int|null, size_kb: float|null} */
    public function imageDetails(?string $path): array
    {
        if (! filled($path) || ! Storage::disk('public')->exists($path)) {
            return ['width' => null, 'height' => null, 'size_kb' => null];
        }

        $absolute = Storage::disk('public')->path($path);
        $size = @filesize($absolute);
        $dimensions = @getimagesize($absolute);

        return [
            'width' => is_array($dimensions) ? (int) $dimensions[0] : null,
            'height' => is_array($dimensions) ? (int) $dimensions[1] : null,
            'size_kb' => is_int($size) ? round($size / 1024, 1) : null,
        ];
    }

    public static function helperText(string $field): string
    {
        $spec = self::IMAGE_SPECS[$field] ?? null;

        if ($spec === null) {
            return 'JPG, PNG, or WebP — max 5 MB.';
        }

        return $spec['recommend'].' Max '.$spec['max_width'].'×'.$spec['max_height'].' px after save. JPG, PNG, or WebP — max 5 MB.';
    }
}
