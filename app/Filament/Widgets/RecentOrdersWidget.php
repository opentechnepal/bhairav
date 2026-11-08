<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Helpers\MoneyHelper;
use App\Models\Order;
use App\Support\ShopContext;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentOrdersWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Recent orders';

    public static function canView(): bool
    {
        return OrderResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        $shopId = app(ShopContext::class)->id();

        return $table
            ->query(
                Order::query()
                    ->where('shop_id', $shopId)
                    ->latest()
                    ->limit(10),
            )
            ->columns([
                TextColumn::make('order_number')->searchable(),
                TextColumn::make('customer_name'),
                TextColumn::make('customer_email')->toggleable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('payment_status')->badge(),
                TextColumn::make('total')->formatStateUsing(fn ($s) => MoneyHelper::format($s)),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->recordUrl(fn (Order $record) => OrderResource::getUrl('view', ['record' => $record]))
            ->paginated(false);
    }
}
