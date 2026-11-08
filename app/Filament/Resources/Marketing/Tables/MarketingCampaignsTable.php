<?php

namespace App\Filament\Resources\Marketing\Tables;

use App\Enums\MarketingCampaignStatus;
use App\Filament\Resources\Marketing\MarketingCampaignResource;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MarketingCampaignsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('subject')
                    ->searchable()
                    ->limit(50),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (MarketingCampaignStatus $state): string => $state->getLabel())
                    ->color(fn (MarketingCampaignStatus $state): string => $state->getColor()),
                TextColumn::make('recipient_count')
                    ->label('Recipients'),
                TextColumn::make('sent_count')
                    ->label('Sent'),
                TextColumn::make('failed_count')
                    ->label('Failed'),
                TextColumn::make('sent_at')
                    ->dateTime()
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->recordUrl(fn ($record) => MarketingCampaignResource::getUrl('edit', ['record' => $record]));
    }
}
