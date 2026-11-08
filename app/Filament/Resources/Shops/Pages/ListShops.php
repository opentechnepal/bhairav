<?php

namespace App\Filament\Resources\Shops\Pages;

use App\Filament\Resources\Shops\ShopResource;
use App\Models\Shop;
use Filament\Resources\Pages\ListRecords;

class ListShops extends ListRecords
{
    protected static string $resource = ShopResource::class;

    public function mount(): void
    {
        parent::mount();

        $shop = ShopResource::getEloquentQuery()->first();

        if ($shop instanceof Shop) {
            $this->redirect(ShopResource::getUrl('edit', ['record' => $shop]));
        }
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
