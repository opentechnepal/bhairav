<?php

namespace App\Filament\Resources\ShopPages;

use App\Filament\Resources\Concerns\ScopesToCurrentShop;
use App\Filament\Resources\ShopPages\Pages\CreateShopPage;
use App\Filament\Resources\ShopPages\Pages\EditShopPage;
use App\Filament\Resources\ShopPages\Pages\ListShopPages;
use App\Filament\Resources\ShopPages\Schemas\ShopPageForm;
use App\Filament\Resources\ShopPages\Tables\ShopPagesTable;
use App\Models\ShopPage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ShopPageResource extends Resource
{
    use ScopesToCurrentShop;

    protected static ?string $model = ShopPage::class;

    protected static ?string $navigationLabel = 'Content pages';

    protected static ?string $modelLabel = 'content page';

    protected static ?string $pluralModelLabel = 'content pages';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return ShopPageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShopPagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopPages::route('/'),
            'create' => CreateShopPage::route('/create'),
            'edit' => EditShopPage::route('/{record}/edit'),
        ];
    }
}
