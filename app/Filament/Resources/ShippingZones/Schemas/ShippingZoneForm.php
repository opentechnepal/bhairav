<?php

namespace App\Filament\Resources\ShippingZones\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ShippingZoneForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('province')
                    ->placeholder('Leave empty for catch-all'),
                TextInput::make('district')
                    ->placeholder('Leave empty for province-wide'),
                TextInput::make('rate')
                    ->required()
                    ->numeric()
                    ->prefix('Rs.'),
            ]);
    }
}
