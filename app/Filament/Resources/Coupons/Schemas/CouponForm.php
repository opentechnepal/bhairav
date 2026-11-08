<?php

namespace App\Filament\Resources\Coupons\Schemas;

use App\Enums\CouponType;
use App\Support\ShopContext;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Coupon')
                    ->schema([
                        TextInput::make('code')
                            ->required()
                            ->maxLength(50)
                            ->unique(
                                modifyRuleUsing: fn ($rule) => $rule->where(
                                    'shop_id',
                                    app(ShopContext::class)->id(),
                                ),
                                ignoreRecord: true,
                            )
                            ->dehydrateStateUsing(fn (?string $state): ?string => $state !== null
                                ? strtoupper(trim($state))
                                : null)
                            ->helperText('Customers enter this code in the cart (web or mobile app).'),
                        Select::make('type')
                            ->options([
                                CouponType::Percentage->value => 'Percentage off subtotal',
                                CouponType::Fixed->value => 'Fixed amount off subtotal',
                                CouponType::FreeShipping->value => 'Free shipping',
                            ])
                            ->required()
                            ->native(false)
                            ->live(),
                        TextInput::make('value')
                            ->label('Discount value')
                            ->numeric()
                            ->prefix('Rs.')
                            ->visible(fn (Get $get): bool => $get('type') !== CouponType::FreeShipping->value)
                            ->required(fn (Get $get): bool => $get('type') !== CouponType::FreeShipping->value)
                            ->helperText(fn (Get $get): ?string => match ($get('type')) {
                                CouponType::Percentage->value => 'Percent off the cart subtotal (e.g. 10 for 10%).',
                                CouponType::Fixed->value => 'Fixed amount deducted from subtotal.',
                                default => null,
                            }),
                        TextInput::make('min_order_amount')
                            ->label('Minimum order amount')
                            ->numeric()
                            ->prefix('Rs.')
                            ->helperText('Leave blank for no minimum.'),
                        TextInput::make('max_uses')
                            ->label('Maximum uses')
                            ->numeric()
                            ->minValue(1)
                            ->helperText('Leave blank for unlimited uses.'),
                        TextInput::make('used_count')
                            ->label('Times used')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false)
                            ->visibleOn('edit'),
                        DateTimePicker::make('starts_at')
                            ->label('Starts at')
                            ->seconds(false),
                        DateTimePicker::make('expires_at')
                            ->label('Expires at')
                            ->seconds(false)
                            ->after('starts_at'),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
