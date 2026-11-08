<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Helpers\MoneyHelper;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Order')
                    ->schema([
                        TextInput::make('order_number')
                            ->disabled(),
                        Select::make('status')
                            ->options(OrderStatus::class)
                            ->required(),
                        Select::make('payment_status')
                            ->options(OrderPaymentStatus::class)
                            ->disabled(),
                        TextInput::make('payment_method')
                            ->disabled(),
                        TextInput::make('payment_gateway')
                            ->disabled(),
                        TextInput::make('discount_amount')
                            ->prefix('Rs.')
                            ->disabled(),
                        TextInput::make('tax_amount')
                            ->prefix('Rs.')
                            ->disabled(),
                        TextInput::make('tracking_number')
                            ->label('Tracking / courier reference')
                            ->maxLength(255)
                            ->placeholder('Optional — shown to customer when shipped'),
                        TextInput::make('subtotal')
                            ->prefix('Rs.')
                            ->formatStateUsing(fn ($state) => $state !== null ? MoneyHelper::format($state) : null)
                            ->disabled(),
                        TextInput::make('shipping_amount')
                            ->prefix('Rs.')
                            ->formatStateUsing(fn ($state) => $state !== null ? MoneyHelper::format($state) : null)
                            ->disabled(),
                        TextInput::make('total')
                            ->prefix('Rs.')
                            ->formatStateUsing(fn ($state) => $state !== null ? MoneyHelper::format($state) : null)
                            ->disabled(),
                        Textarea::make('notes')
                            ->label('Customer notes')
                            ->columnSpanFull(),
                        Textarea::make('admin_notes')
                            ->label('Admin notes (private)')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Line items')
                    ->schema([
                        Repeater::make('items')
                            ->relationship('items')
                            ->schema([
                                TextInput::make('product_name')
                                    ->disabled(),
                                TextInput::make('variant_name')
                                    ->label('Variant')
                                    ->disabled()
                                    ->placeholder('—'),
                                TextInput::make('quantity')
                                    ->disabled(),
                                TextInput::make('unit_price')
                                    ->label('Unit price')
                                    ->prefix('Rs.')
                                    ->formatStateUsing(fn ($state) => $state !== null ? MoneyHelper::format($state) : null)
                                    ->disabled(),
                                TextInput::make('line_total')
                                    ->label('Line total')
                                    ->prefix('Rs.')
                                    ->formatStateUsing(fn ($state) => $state !== null ? MoneyHelper::format($state) : null)
                                    ->disabled(),
                            ])
                            ->columns(3)
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
                Section::make('Customer details')
                    ->schema([
                        TextInput::make('customer_name')
                            ->disabled(),
                        TextInput::make('customer_email')
                            ->disabled(),
                        TextInput::make('customer_phone')
                            ->disabled(),
                        TextInput::make('shipping_street')
                            ->label('Street / Tole')
                            ->disabled(),
                        TextInput::make('shipping_municipality')
                            ->disabled(),
                        TextInput::make('shipping_ward')
                            ->disabled(),
                        TextInput::make('shipping_district')
                            ->disabled(),
                        TextInput::make('shipping_province')
                            ->disabled(),
                    ])
                    ->columns(2),
            ]);
    }
}
