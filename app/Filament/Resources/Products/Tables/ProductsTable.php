<?php

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Resources\Products\ProductResource;
use App\Helpers\MoneyHelper;
use App\Models\Product;
use App\Support\ShopContext;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->recordUrl(fn (Product $record): string => ProductResource::getUrl('edit', ['record' => $record]))
            ->recordActionsColumnLabel('Actions')
            ->recordActionsPosition(RecordActionsPosition::BeforeColumns)
            ->columns([
                ImageColumn::make('images.path')
                    ->label('')
                    ->disk('public')
                    ->circular()
                    ->stacked()
                    ->limit(1)
                    ->defaultImageUrl(asset('images/product-placeholder.svg')),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('sku')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('category.name')
                    ->label('Category')
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('price')
                    ->formatStateUsing(fn ($state) => MoneyHelper::format($state))
                    ->sortable(),
                TextColumn::make('stock_quantity')
                    ->label('Stock')
                    ->badge()
                    ->color(fn (Product $record): string => match ($record->stockStatus()) {
                        'out_of_stock' => 'danger',
                        'low_stock' => 'warning',
                        default => 'success',
                    })
                    ->formatStateUsing(fn ($state, Product $record) => $record->track_stock
                        ? (string) $state
                        : '∞'),
                ToggleColumn::make('is_active')
                    ->label('Active'),
                IconColumn::make('is_featured')
                    ->boolean()
                    ->label('Featured')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Active'),
                TernaryFilter::make('is_featured')
                    ->label('Featured'),
                TernaryFilter::make('on_sale')
                    ->label('On sale')
                    ->queries(
                        true: fn ($query) => $query
                            ->whereNotNull('compare_price')
                            ->whereColumn('compare_price', '>', 'price'),
                        false: fn ($query) => $query->where(fn ($q) => $q
                            ->whereNull('compare_price')
                            ->orWhereColumn('compare_price', '<=', 'price')),
                    ),
                SelectFilter::make('category_id')
                    ->relationship(
                        'category',
                        'name',
                        fn ($query) => $query->where('shop_id', app(ShopContext::class)->id()),
                    )
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('low_stock')
                    ->label('Low stock')
                    ->queries(
                        true: fn ($query) => $query
                            ->where('track_stock', true)
                            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold'),
                        false: fn ($query) => $query->where(fn ($q) => $q
                            ->where('track_stock', false)
                            ->orWhereColumn('stock_quantity', '>', 'low_stock_threshold')),
                    ),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('activate')
                        ->label('Activate')
                        ->icon('heroicon-o-check-circle')
                        ->action(fn (Collection $records) => $records->each->update(['is_active' => true]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('deactivate')
                        ->label('Deactivate')
                        ->icon('heroicon-o-x-circle')
                        ->action(fn (Collection $records) => $records->each->update(['is_active' => false]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('putOnSale')
                        ->label('Put on sale')
                        ->icon('heroicon-o-tag')
                        ->form([
                            Select::make('mode')
                                ->label('Sale type')
                                ->options([
                                    'percent' => 'Percentage off current price',
                                    'fixed_compare' => 'Fixed compare-at price',
                                ])
                                ->required()
                                ->native(false)
                                ->live(),
                            TextInput::make('percent')
                                ->label('Discount (%)')
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(99)
                                ->suffix('%')
                                ->required(fn (Get $get): bool => $get('mode') === 'percent')
                                ->visible(fn (Get $get): bool => $get('mode') === 'percent'),
                            TextInput::make('compare_price')
                                ->label('Compare at price')
                                ->numeric()
                                ->prefix('Rs.')
                                ->required(fn (Get $get): bool => $get('mode') === 'fixed_compare')
                                ->visible(fn (Get $get): bool => $get('mode') === 'fixed_compare'),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $records->each(function (Product $product) use ($data): void {
                                $comparePrice = match ($data['mode']) {
                                    'percent' => round(
                                        (float) $product->price / (1 - ((float) $data['percent'] / 100)),
                                        2,
                                    ),
                                    default => (float) $data['compare_price'],
                                };

                                if ($comparePrice <= (float) $product->price) {
                                    return;
                                }

                                $product->update(['compare_price' => $comparePrice]);
                            });
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('removeSale')
                        ->label('Remove sale')
                        ->icon('heroicon-o-x-mark')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['compare_price' => null]))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
