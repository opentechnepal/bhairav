<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class FileUploadService
{
    public const MAX_BYTES = 5_242_880; // 5 MB

    /** @var array<string, string> */
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    public function storeImage(UploadedFile $file, string $directory): string
    {
        $mime = $this->detectMimeType($file);
        $extension = self::ALLOWED_MIMES[$mime] ?? null;

        if ($extension === null) {
            throw new InvalidArgumentException('Unsupported image type. Allowed: JPEG, PNG, WebP, GIF.');
        }

        if ($file->getSize() > self::MAX_BYTES) {
            throw new InvalidArgumentException('Image exceeds the 5 MB limit.');
        }

        $filename = Str::uuid()->toString().'.'.$extension;
        $path = trim($directory, '/').'/'.$filename;
        $binary = $this->stripExif($file, $mime);

        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    public function url(string $path): string
    {
        return Storage::disk('public')->url($path);
    }

    public function optimizeStoredPublicImage(string $path, int $maxWidth, int $maxHeight): ?string
    {
        if (! Storage::disk('public')->exists($path)) {
            return null;
        }

        if (! extension_loaded('gd')) {
            return $path;
        }

        $absolute = Storage::disk('public')->path($path);
        $dimensions = @getimagesize($absolute);

        if (! is_array($dimensions)) {
            return $path;
        }

        [$width, $height, $type] = $dimensions;

        if ($width <= $maxWidth && $height <= $maxHeight) {
            return $path;
        }

        $ratio = min($maxWidth / $width, $maxHeight / $height, 1);
        $targetWidth = max(1, (int) round($width * $ratio));
        $targetHeight = max(1, (int) round($height * $ratio));

        $source = $this->createImageFromFile($absolute, (int) $type);

        if ($source === false) {
            return $path;
        }

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);

        if (in_array($type, [IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefill($canvas, 0, 0, $transparent);
        }

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imagedestroy($source);

        $binary = $this->encodeImage($canvas, (int) $type);
        imagedestroy($canvas);

        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    protected function createImageFromFile(string $path, int $type): \GdImage|false
    {
        return match ($type) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($path),
            IMAGETYPE_PNG => imagecreatefrompng($path),
            IMAGETYPE_GIF => imagecreatefromgif($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($path) : false,
            default => false,
        };
    }

    protected function encodeImage(\GdImage $image, int $type): string
    {
        ob_start();

        match ($type) {
            IMAGETYPE_JPEG => imagejpeg($image, null, 90),
            IMAGETYPE_PNG => imagepng($image),
            IMAGETYPE_GIF => imagegif($image),
            IMAGETYPE_WEBP => imagewebp($image, null, 90),
            default => imagepng($image),
        };

        return (string) ob_get_clean();
    }

    protected function detectMimeType(UploadedFile $file): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file->getRealPath() ?: $file->getPathname());

        if (! is_string($mime) || $mime === '') {
            throw new InvalidArgumentException('Unable to determine file type.');
        }

        return $mime;
    }

    protected function stripExif(UploadedFile $file, string $mime): string
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('GD extension is required for secure image uploads.');
        }

        $sourcePath = $file->getRealPath() ?: $file->getPathname();

        return match ($mime) {
            'image/jpeg' => $this->rewriteJpeg($sourcePath),
            'image/png' => $this->rewritePng($sourcePath),
            'image/gif' => $this->rewriteGif($sourcePath),
            'image/webp' => $this->rewriteWebp($sourcePath),
            default => throw new InvalidArgumentException('Unsupported image type.'),
        };
    }

    protected function rewriteJpeg(string $path): string
    {
        $image = imagecreatefromjpeg($path);
        if ($image === false) {
            throw new InvalidArgumentException('Invalid JPEG image.');
        }

        ob_start();
        imagejpeg($image, null, 90);
        imagedestroy($image);

        return (string) ob_get_clean();
    }

    protected function rewritePng(string $path): string
    {
        $image = imagecreatefrompng($path);
        if ($image === false) {
            throw new InvalidArgumentException('Invalid PNG image.');
        }

        ob_start();
        imagepng($image);
        imagedestroy($image);

        return (string) ob_get_clean();
    }

    protected function rewriteGif(string $path): string
    {
        $image = imagecreatefromgif($path);
        if ($image === false) {
            throw new InvalidArgumentException('Invalid GIF image.');
        }

        ob_start();
        imagegif($image);
        imagedestroy($image);

        return (string) ob_get_clean();
    }

    protected function rewriteWebp(string $path): string
    {
        if (! function_exists('imagecreatefromwebp')) {
            throw new RuntimeException('WebP support is not available in GD.');
        }

        $image = imagecreatefromwebp($path);
        if ($image === false) {
            throw new InvalidArgumentException('Invalid WebP image.');
        }

        ob_start();
        imagewebp($image, null, 90);
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}
