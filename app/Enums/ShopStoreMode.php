<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ShopStoreMode: string implements HasLabel
{
    case FullStore = 'full_store';
    case CatalogOnly = 'catalog_only';

    public function getLabel(): string
    {
        return match ($this) {
            self::FullStore => 'Full online store (cart & checkout)',
            self::CatalogOnly => 'Catalog / showcase (inquiry only, no checkout)',
        };
    }

    public function checkoutEnabled(): bool
    {
        return $this === self::FullStore;
    }
}
