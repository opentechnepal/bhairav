<?php

namespace App\Filament\Resources\Marketing;

use App\Filament\Resources\Concerns\ScopesToCurrentShop;
use App\Filament\Resources\Marketing\Pages\CreateMarketingContact;
use App\Filament\Resources\Marketing\Pages\EditMarketingContact;
use App\Filament\Resources\Marketing\Pages\ListMarketingContacts;
use App\Filament\Resources\Marketing\Schemas\MarketingContactForm;
use App\Filament\Resources\Marketing\Tables\MarketingContactsTable;
use App\Models\MarketingContact;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MarketingContactResource extends Resource
{
    use ScopesToCurrentShop;

    protected static ?string $model = MarketingContact::class;

    protected static ?string $navigationLabel = 'Contacts';

    protected static ?string $modelLabel = 'contact';

    protected static ?string $pluralModelLabel = 'contacts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|\UnitEnum|null $navigationGroup = 'CRM';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return MarketingContactForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MarketingContactsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMarketingContacts::route('/'),
            'create' => CreateMarketingContact::route('/create'),
            'edit' => EditMarketingContact::route('/{record}/edit'),
        ];
    }
}
