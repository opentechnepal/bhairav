<?php

namespace App\Filament\Resources\ShopPages\Pages;

use App\Filament\Resources\ShopPages\ShopPageResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShopPage extends EditRecord
{
    protected static string $resource = ShopPageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
