<?php

namespace App\Filament\Resources\ShopPages\Tables;

use App\Filament\Resources\ShopPages\ShopPageResource;
use App\Models\ShopPage;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ShopPagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('slug'),
                IconColumn::make('is_published')->boolean()->label('Live'),
                TextColumn::make('sort_order')->sortable(),
            ])
            ->defaultSort('sort_order')
            ->recordUrl(fn (ShopPage $record): string => ShopPageResource::getUrl('edit', ['record' => $record]));
    }
}
