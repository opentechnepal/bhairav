<?php

namespace App\Filament\Resources\PopupAds;

use App\Filament\Resources\Concerns\ScopesToCurrentShop;
use App\Filament\Resources\PopupAds\Pages\CreatePopupAd;
use App\Filament\Resources\PopupAds\Pages\EditPopupAd;
use App\Filament\Resources\PopupAds\Pages\ListPopupAds;
use App\Filament\Resources\PopupAds\Schemas\PopupAdForm;
use App\Filament\Resources\PopupAds\Tables\PopupAdsTable;
use App\Models\ShopPopupAd;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PopupAdResource extends Resource
{
    use ScopesToCurrentShop;

    protected static ?string $model = ShopPopupAd::class;

    protected static ?string $navigationLabel = 'Popup ads';

    protected static ?string $modelLabel = 'popup ad';

    protected static ?string $pluralModelLabel = 'popup ads';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|\UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return PopupAdForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PopupAdsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPopupAds::route('/'),
            'create' => CreatePopupAd::route('/create'),
            'edit' => EditPopupAd::route('/{record}/edit'),
        ];
    }
}
