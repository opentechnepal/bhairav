<?php

namespace App\Support;

/**
 * Immutable SEO payload for storefront pages (meta, Open Graph, Twitter).
 */
readonly class SeoData
{
    public function __construct(
        public string $title,
        public string $description,
        public string $robots,
        public string $canonical,
        public string $ogType = 'website',
        public ?string $ogImage = null,
    ) {}

    public function isIndexable(): bool
    {
        return str_starts_with($this->robots, 'index');
    }
}
