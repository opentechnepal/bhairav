<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Enums\PetType;
use App\Support\ShopContext;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        $shopId = app(ShopContext::class)->id();

        return $schema
            ->columns(2)
            ->components([
                Section::make('Category')
                    ->schema([
                        Select::make('parent_id')
                            ->label('Parent category')
                            ->relationship(
                                'parent',
                                'name',
                                fn ($query, ?string $operation, $record) => $query
                                    ->where('shop_id', $shopId)
                                    ->when($record, fn ($q) => $q->where('id', '!=', $record->id)),
                            )
                            ->searchable()
                            ->preload()
                            ->placeholder('None (top level)'),
                        TextInput::make('name')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                        TextInput::make('slug')
                            ->required(),
                        Select::make('pet_type')
                            ->label('Pet type')
                            ->options(PetType::options())
                            ->placeholder('General / mixed')
                            ->helperText('Used to filter catalog by companion animal.'),
                        Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),
                        FileUpload::make('image')
                            ->image()
                            ->disk('public')
                            ->directory('categories')
                            ->maxSize(5120)
                            ->columnSpanFull(),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->default(0)
                            ->helperText('Lower numbers appear first in navigation.'),
                        Toggle::make('is_active')
                            ->default(true),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('SEO')
                    ->schema([
                        TextInput::make('meta_title')
                            ->maxLength(70),
                        Textarea::make('meta_description')
                            ->maxLength(160)
                            ->rows(2)
                            ->columnSpanFull(),
                    ])
                    ->collapsed()
                    ->columnSpanFull(),
            ]);
    }
}
