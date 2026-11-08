<?php

namespace App\Filament\Resources\Marketing\Tables;

use App\Enums\MarketingContactSource;
use App\Filament\Resources\Orders\OrderResource;
use App\Helpers\MoneyHelper;
use App\Models\MarketingContact;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class MarketingContactsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('last_order_at', 'desc')
            ->columns([
                TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('source')
                    ->badge()
                    ->formatStateUsing(fn (MarketingContactSource $state): string => $state->getLabel()),
                TextColumn::make('order_count')
                    ->label('Orders')
                    ->sortable(),
                TextColumn::make('total_spent')
                    ->label('Total spent')
                    ->formatStateUsing(fn ($state) => MoneyHelper::format($state))
                    ->sortable(),
                TextColumn::make('last_order_at')
                    ->label('Last order')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
                IconColumn::make('subscribed')
                    ->boolean()
                    ->label('Subscribed'),
            ])
            ->filters([
                TernaryFilter::make('subscribed'),
                SelectFilter::make('source')
                    ->options(MarketingContactSource::class),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->recordUrl(fn (MarketingContact $record): ?string => $record->order_count > 0
                ? OrderResource::getUrl('index', ['tableSearch' => $record->email])
                : null);
    }
}
