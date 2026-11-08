<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Models\Tag;
use App\Support\ShopContext;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        $shopId = app(ShopContext::class)->id();

        return $schema
            ->columns(2)
            ->components([
                Section::make('Product details')
                    ->schema([
                        Select::make('category_id')
                            ->relationship('category', 'name', fn ($query) => $query->where('shop_id', $shopId))
                            ->searchable()
                            ->preload(),
                        TextInput::make('name')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                        TextInput::make('brand')
                            ->maxLength(120)
                            ->helperText('Optional manufacturer or brand name.'),
                        TextInput::make('slug')
                            ->required()
                            ->columnSpanFull(),
                        Textarea::make('short_description')
                            ->rows(2)
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->rows(4)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('Pricing & inventory')
                    ->schema([
                        TextInput::make('price')
                            ->required()
                            ->numeric()
                            ->prefix('Rs.'),
                        TextInput::make('compare_price')
                            ->label('Compare at price')
                            ->numeric()
                            ->prefix('Rs.')
                            ->helperText('When higher than price, shows a sale badge on web and in the mobile app Special offers section.'),
                        TextInput::make('cost_price')
                            ->label('Cost price (internal)')
                            ->numeric()
                            ->prefix('Rs.')
                            ->helperText('Never shown to customers. Used for profit analytics.'),
                        TextInput::make('stock_quantity')
                            ->label('Stock quantity')
                            ->required()
                            ->numeric()
                            ->default(0),
                        TextInput::make('low_stock_threshold')
                            ->numeric()
                            ->default(5),
                        Toggle::make('track_stock')
                            ->default(true),
                        TextInput::make('sku')
                            ->label('SKU'),
                        TextInput::make('weight')
                            ->numeric()
                            ->suffix('kg'),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->default(0),
                    ])
                    ->columns(2),
                Section::make('Images')
                    ->schema([
                        Repeater::make('images')
                            ->relationship('images')
                            ->schema([
                                FileUpload::make('path')
                                    ->label('Image')
                                    ->image()
                                    ->disk('public')
                                    ->directory('products')
                                    ->maxSize(5120)
                                    ->required(),
                                TextInput::make('alt_text')
                                    ->label('Alt text'),
                                TextInput::make('sort_order')
                                    ->numeric()
                                    ->default(0),
                                Toggle::make('is_primary')
                                    ->label('Primary image'),
                            ])
                            ->columns(4)
                            ->defaultItems(0)
                            ->reorderable()
                            ->orderColumn('sort_order')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull()
                    ->collapsed(fn (?string $operation) => $operation === 'edit'),
                Section::make('Tags')
                    ->schema([
                        Select::make('tags')
                            ->relationship('tags', 'name', fn ($query) => $query->where('shop_id', $shopId))
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                                TextInput::make('slug')->required(),
                            ])
                            ->createOptionUsing(function (array $data) use ($shopId) {
                                return Tag::create([
                                    'shop_id' => $shopId,
                                    'name' => $data['name'],
                                    'slug' => $data['slug'] ?? Str::slug($data['name']),
                                ])->id;
                            })
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull()
                    ->collapsed(),
                Section::make('Variants')
                    ->description('Build variants with attribute values (e.g. Color + Size).')
                    ->schema([
                        Repeater::make('variants')
                            ->relationship('variants')
                            ->schema([
                                TextInput::make('sku')
                                    ->label('SKU'),
                                TextInput::make('name')
                                    ->helperText('Fallback label when attributes are not set.'),
                                TextInput::make('price_modifier')
                                    ->numeric()
                                    ->prefix('Rs.')
                                    ->default(0)
                                    ->helperText('Added to base price. Can be negative.'),
                                TextInput::make('price')
                                    ->numeric()
                                    ->prefix('Rs.')
                                    ->helperText('Optional fixed price override.'),
                                TextInput::make('stock_quantity')
                                    ->numeric()
                                    ->default(0)
                                    ->required(),
                                TextInput::make('weight_grams')
                                    ->label('Weight (g)')
                                    ->numeric()
                                    ->helperText('Optional — for shipping calculations.'),
                                Toggle::make('is_default')
                                    ->label('Default variant')
                                    ->helperText('Pre-selected on the product page.'),
                                Toggle::make('is_active')
                                    ->default(true),
                                TextInput::make('sort_order')
                                    ->numeric()
                                    ->default(0),
                                Select::make('attributeValues')
                                    ->label('Attributes')
                                    ->relationship('attributeValues', 'value')
                                    ->multiple()
                                    ->searchable()
                                    ->preload()
                                    ->options(function () use ($shopId) {
                                        return ProductAttributeValue::query()
                                            ->whereHas('attribute', fn ($q) => $q->where('shop_id', $shopId))
                                            ->with('attribute')
                                            ->get()
                                            ->mapWithKeys(fn ($value) => [
                                                $value->id => $value->attribute->name.': '.$value->value,
                                            ]);
                                    })
                                    ->createOptionForm([
                                        Select::make('attribute_id')
                                            ->label('Attribute')
                                            ->options(fn () => ProductAttribute::where('shop_id', $shopId)->pluck('name', 'id'))
                                            ->required()
                                            ->createOptionForm([
                                                TextInput::make('name')->required(),
                                            ])
                                            ->createOptionUsing(fn (array $data) => ProductAttribute::create([
                                                'shop_id' => $shopId,
                                                'name' => $data['name'],
                                            ])->id),
                                        TextInput::make('value')->required(),
                                    ])
                                    ->createOptionUsing(function (array $data) {
                                        return ProductAttributeValue::create([
                                            'attribute_id' => $data['attribute_id'],
                                            'value' => $data['value'],
                                        ])->id;
                                    })
                                    ->columnSpanFull(),
                            ])
                            ->columns(2)
                            ->defaultItems(0)
                            ->reorderable()
                            ->orderColumn('sort_order')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull()
                    ->collapsed(),
                Section::make('Visibility')
                    ->schema([
                        Toggle::make('is_active')
                            ->default(true),
                        Toggle::make('is_featured')
                            ->default(false)
                            ->helperText('Shows in the mobile app Featured picks row on the home screen.'),
                    ])
                    ->columns(2),
                Section::make('SEO')
                    ->schema([
                        TextInput::make('meta_title')
                            ->maxLength(70)
                            ->helperText('Up to 70 characters. Leave blank to use the product name.'),
                        Textarea::make('meta_description')
                            ->maxLength(160)
                            ->rows(3)
                            ->helperText('Up to 160 characters.')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull()
                    ->collapsed(),
            ]);
    }
}
