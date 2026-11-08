<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Helpers\MoneyHelper;
use App\Models\Order;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Order summary')
                    ->schema([
                        TextEntry::make('order_number'),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('payment_status')->badge(),
                        TextEntry::make('customer_name'),
                        TextEntry::make('customer_email'),
                        TextEntry::make('customer_phone'),
                        TextEntry::make('total')->formatStateUsing(fn ($s) => MoneyHelper::format($s)),
                        TextEntry::make('created_at')->dateTime(),
                    ])
                    ->columns(3),
                Section::make('Shipping address')
                    ->schema([
                        TextEntry::make('shipping_address')
                            ->label('Address')
                            ->state(fn (Order $record): string => $record->formatShippingAddress())
                            ->prose()
                            ->extraAttributes(['class' => 'whitespace-pre-line']),
                    ]),
                Section::make('Line items')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->schema([
                                TextEntry::make('product_name'),
                                TextEntry::make('variant_label')->label('Variant')->placeholder('—'),
                                TextEntry::make('sku')->placeholder('—'),
                                TextEntry::make('quantity'),
                                TextEntry::make('unit_price')->formatStateUsing(fn ($s) => MoneyHelper::format($s)),
                                TextEntry::make('subtotal')->formatStateUsing(fn ($s) => MoneyHelper::format($s)),
                            ])
                            ->columns(6),
                    ]),
                Section::make('Status history')
                    ->schema([
                        RepeatableEntry::make('statusHistory')
                            ->schema([
                                TextEntry::make('status')->badge(),
                                TextEntry::make('note')->placeholder('—'),
                                TextEntry::make('changedByUser.name')->label('Changed by')->placeholder('System'),
                                TextEntry::make('created_at')->dateTime(),
                            ])
                            ->columns(4),
                    ]),
                Section::make('Notes')
                    ->schema([
                        TextEntry::make('notes')->label('Customer notes')->placeholder('—'),
                        TextEntry::make('admin_notes')->label('Admin notes (private)')->placeholder('—')->prose(),
                    ]),
            ]);
    }
}
