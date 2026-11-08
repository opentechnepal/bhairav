<?php

namespace App\Filament\Resources\PopupAds\Schemas;

use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PopupAdForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Popup content')
                    ->schema([
                        TextInput::make('title')
                            ->label('Internal label')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        FileUpload::make('image_path')
                            ->label('Banner image')
                            ->image()
                            ->disk('public')
                            ->directory('popup-ads')
                            ->maxSize(5120)
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('cta_label')
                            ->label('Button text')
                            ->default('Shop now')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('cta_url')
                            ->label('Button link')
                            ->placeholder('Leave empty for products page')
                            ->maxLength(500)
                            ->helperText('Full URL or site path (e.g. /products). Defaults to the product catalog.'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('Schedule & visibility')
                    ->schema([
                        DateTimePicker::make('starts_at')
                            ->label('Start')
                            ->seconds(false)
                            ->helperText('Leave empty to show immediately when active.'),
                        DateTimePicker::make('ends_at')
                            ->label('End')
                            ->seconds(false)
                            ->helperText('Leave empty for no expiry.')
                            ->rule(function (Get $get): Closure {
                                return function (string $attribute, mixed $value, Closure $fail) use ($get) {
                                    $starts = $get('starts_at');
                                    if ($value && $starts && $value <= $starts) {
                                        $fail('The end date must be after the start date.');
                                    }
                                };
                            }),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                        TextInput::make('sort_order')
                            ->label('Priority')
                            ->numeric()
                            ->default(0)
                            ->helperText('Higher numbers win when multiple ads overlap.'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
