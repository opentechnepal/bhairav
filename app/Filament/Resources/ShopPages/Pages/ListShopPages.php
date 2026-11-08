<?php

namespace App\Filament\Resources\ShopPages\Pages;

use App\Filament\Resources\ShopPages\ShopPageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListShopPages extends ListRecords
{
    protected static string $resource = ShopPageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
