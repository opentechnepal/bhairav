<?php

namespace App\Filament\Resources\HeroSlides\Schemas;

use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class HeroSlideForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Slide content')
                    ->schema([
                        TextInput::make('title')
                            ->label('Internal label')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        FileUpload::make('image_path')
                            ->label('Hero image')
                            ->image()
                            ->disk('public')
                            ->directory('hero-slides')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->panelLayout('compact')
                            ->imagePreviewHeight('160')
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('eyebrow')
                            ->label('Eyebrow')
                            ->placeholder('Ships across Nepal')
                            ->maxLength(120)
                            ->columnSpanFull(),
                        TextInput::make('headline')
                            ->label('Headline')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('subtitle')
                            ->label('Subtitle')
                            ->maxLength(500)
                            ->columnSpanFull(),
                        TextInput::make('cta_label')
                            ->label('Primary button')
                            ->default('Shop now')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('cta_url')
                            ->label('Primary link')
                            ->placeholder('/products')
                            ->maxLength(500)
                            ->helperText('Full URL or path. Defaults to products.'),
                        TextInput::make('secondary_cta_label')
                            ->label('Secondary button')
                            ->placeholder('Groceries')
                            ->maxLength(100),
                        TextInput::make('secondary_cta_url')
                            ->label('Secondary link')
                            ->placeholder('/products?category=groceries')
                            ->maxLength(500),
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
                            ->helperText('Higher numbers appear first in the carousel.'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
