<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Helpers\MoneyHelper;
use App\Models\Order;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(25)
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->recordActionsColumnLabel('Actions')
            ->recordActionsPosition(RecordActionsPosition::BeforeColumns)
            ->columns([
                TextColumn::make('order_number')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable(),
                TextColumn::make('customer_email')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->getLabel())
                    ->color(fn (OrderStatus $state): string => $state->getColor())
                    ->sortable(),
                TextColumn::make('payment_status')
                    ->badge()
                    ->formatStateUsing(fn (?OrderPaymentStatus $state): string => $state?->getLabel() ?? '—')
                    ->color(fn (?OrderPaymentStatus $state): string => $state?->getColor() ?? 'gray')
                    ->sortable(),
                TextColumn::make('total')
                    ->formatStateUsing(fn ($state) => MoneyHelper::format($state))
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(OrderStatus::class)
                    ->multiple(),
                SelectFilter::make('payment_status')
                    ->options(OrderPaymentStatus::class)
                    ->multiple(),
                Filter::make('created_at')
                    ->form([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'], fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                Action::make('confirmManualPayment')
                    ->label('Confirm payment')
                    ->color('success')
                    ->visible(fn (Order $record) => $record->isManualPayment() && $record->payment_status === OrderPaymentStatus::Pending)
                    ->action(function (Order $record) {
                        app(OrderService::class)->confirmManualPayment($record);
                        Notification::make()->title('Payment confirmed')->success()->send();
                    }),
                Action::make('confirmCod')
                    ->label('Confirm COD')
                    ->color('warning')
                    ->visible(fn (Order $record) => $record->isCod() && $record->status === OrderStatus::Pending)
                    ->action(function (Order $record) {
                        app(OrderService::class)->confirmCod($record);
                        Notification::make()->title('COD order confirmed')->success()->send();
                    }),
                Action::make('collectCod')
                    ->label('Cash collected')
                    ->color('success')
                    ->visible(fn (Order $record) => $record->isCod() && $record->status === OrderStatus::Confirmed)
                    ->action(function (Order $record) {
                        app(OrderService::class)->collectCod($record);
                        Notification::make()->title('Cash marked as collected')->success()->send();
                    }),
                ViewAction::make(),
            ]);
    }
}
