<?php

namespace App\Filament\Resources\ShopPages\Schemas;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ShopPageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($set, ?string $state, $get) {
                        if (! filled($get('slug'))) {
                            $set('slug', Str::slug($state ?? ''));
                        }
                    }),
                TextInput::make('slug')
                    ->required()
                    ->maxLength(120)
                    ->helperText('URL: /pages/{slug} — use about, privacy, returns, etc.'),
                Toggle::make('is_published')
                    ->label('Published')
                    ->default(true),
                TextInput::make('sort_order')
                    ->numeric()
                    ->default(0),
                RichEditor::make('body')
                    ->columnSpanFull(),
            ]);
    }
}
