<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Support\ShopContext;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LowStockProductsWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Low stock products';

    public static function canView(): bool
    {
        return ProductResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        $shopId = app(ShopContext::class)->id();

        return $table
            ->query(
                Product::query()
                    ->where('shop_id', $shopId)
                    ->where('is_active', true)
                    ->where('stock_quantity', '<=', 5)
                    ->orderBy('stock_quantity')
                    ->limit(10),
            )
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('sku')->placeholder('—'),
                TextColumn::make('stock_quantity')->label('Stock')->color('danger'),
                TextColumn::make('price')->money('NPR'),
            ])
            ->recordUrl(fn (Product $record) => ProductResource::getUrl('edit', ['record' => $record]))
            ->paginated(false);
    }
}
