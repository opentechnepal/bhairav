<?php

namespace App\Filament\Resources\HeroSlides\Tables;

use App\Filament\Resources\HeroSlides\HeroSlideResource;
use App\Models\ShopHeroSlide;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class HeroSlidesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'desc')
            ->defaultPaginationPageOption(25)
            ->recordUrl(fn (ShopHeroSlide $record): string => HeroSlideResource::getUrl('edit', ['record' => $record]))
            ->recordActionsColumnLabel('Actions')
            ->recordActionsPosition(RecordActionsPosition::BeforeColumns)
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Image')
                    ->disk('public')
                    ->height(48),
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('headline')
                    ->limit(40)
                    ->toggleable(),
                TextColumn::make('schedule_status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (ShopHeroSlide $record): string => $record->scheduleStatus())
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'scheduled' => 'warning',
                        'expired' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => Str::title($state)),
                TextColumn::make('sort_order')
                    ->label('Priority')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
