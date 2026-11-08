<?php

namespace App\Filament\Resources\Coupons\Tables;

use App\Enums\CouponType;
use App\Filament\Resources\Coupons\CouponResource;
use App\Helpers\MoneyHelper;
use App\Models\Coupon;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->recordUrl(fn (Coupon $record): string => CouponResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('code')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (CouponType $state): string => match ($state) {
                        CouponType::Percentage => 'Percentage',
                        CouponType::Fixed => 'Fixed',
                        CouponType::FreeShipping => 'Free shipping',
                    }),
                TextColumn::make('value')
                    ->label('Value')
                    ->formatStateUsing(function ($state, Coupon $record): string {
                        if ($record->type === CouponType::Percentage) {
                            return rtrim(rtrim(number_format((float) $state, 2), '0'), '.').'%';
                        }

                        if ($record->type === CouponType::FreeShipping) {
                            return '—';
                        }

                        return MoneyHelper::format($state);
                    }),
                TextColumn::make('used_count')
                    ->label('Used')
                    ->formatStateUsing(fn ($state, Coupon $record): string => $record->max_uses !== null
                        ? "{$state} / {$record->max_uses}"
                        : (string) $state),
                TextColumn::make('expires_at')
                    ->dateTime()
                    ->placeholder('No expiry')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Active'),
                SelectFilter::make('type')
                    ->options([
                        CouponType::Percentage->value => 'Percentage',
                        CouponType::Fixed->value => 'Fixed',
                        CouponType::FreeShipping->value => 'Free shipping',
                    ]),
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
