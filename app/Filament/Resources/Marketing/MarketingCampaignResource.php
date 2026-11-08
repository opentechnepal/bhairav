<?php

namespace App\Filament\Resources\Marketing;

use App\Filament\Resources\Concerns\ScopesToCurrentShop;
use App\Filament\Resources\Marketing\Pages\CreateMarketingCampaign;
use App\Filament\Resources\Marketing\Pages\EditMarketingCampaign;
use App\Filament\Resources\Marketing\Pages\ListMarketingCampaigns;
use App\Filament\Resources\Marketing\Schemas\MarketingCampaignForm;
use App\Filament\Resources\Marketing\Tables\MarketingCampaignsTable;
use App\Models\MarketingCampaign;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MarketingCampaignResource extends Resource
{
    use ScopesToCurrentShop;

    protected static ?string $model = MarketingCampaign::class;

    protected static ?string $navigationLabel = 'Campaigns';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|\UnitEnum|null $navigationGroup = 'CRM';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return MarketingCampaignForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MarketingCampaignsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMarketingCampaigns::route('/'),
            'create' => CreateMarketingCampaign::route('/create'),
            'edit' => EditMarketingCampaign::route('/{record}/edit'),
        ];
    }
}
