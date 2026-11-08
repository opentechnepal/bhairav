<?php

namespace App\Filament\Resources\Shops\Tables;

use App\Filament\Resources\Shops\ShopResource;
use App\Models\Shop;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;

class ShopsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultPaginationPageOption(25)
            ->recordUrl(fn (Shop $record): string => ShopResource::getUrl('edit', ['record' => $record]))
            ->recordActionsColumnLabel('Actions')
            ->recordActionsPosition(RecordActionsPosition::BeforeColumns)
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('payment_summary')
                    ->label('Payments')
                    ->state(fn (Shop $record): string => self::paymentSummary($record)),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                //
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

    private static function paymentSummary(Shop $shop): string
    {
        $methods = [];

        if ($shop->esewa_enabled) {
            $methods[] = 'eSewa';
        }
        if ($shop->imepay_enabled) {
            $methods[] = 'IME Pay';
        }
        if ($shop->khalti_enabled) {
            $methods[] = 'Khalti';
        }
        if ($shop->cod_enabled) {
            $methods[] = 'COD';
        }
        if ($shop->manual_payment_enabled) {
            $methods[] = 'QR/Bank';
        }

        return $methods !== [] ? implode(', ', $methods) : 'None';
    }
}
