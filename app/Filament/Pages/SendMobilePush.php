<?php

namespace App\Filament\Pages;

use App\Jobs\SendShopPushNotification;
use App\Models\Product;
use App\Services\FcmNotificationService;
use App\Support\ShopContext;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class SendMobilePush extends Page implements HasForms
{
    use HasPageShield;
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static string|\UnitEnum|null $navigationGroup = 'CRM';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Mobile push';

    protected static ?string $title = 'Send mobile push';

    protected static ?string $slug = 'send-mobile-push';

    public ?string $titleField = null;

    public ?string $bodyField = null;

    public string $audience = 'all_devices';

    public int $recentDays = 30;

    public string $deepLinkTarget = 'none';

    public ?string $productSlug = null;

    public function mount(): void
    {
        $this->form->fill([
            'titleField' => $this->titleField,
            'bodyField' => $this->bodyField,
            'audience' => $this->audience,
            'recentDays' => $this->recentDays,
            'deepLinkTarget' => $this->deepLinkTarget,
            'productSlug' => $this->productSlug,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $shopId = app(ShopContext::class)->id();

        return $schema
            ->components([
                Section::make('Notification')
                    ->description('Sends a promotional push to app users with registered devices. Delivery is queued.')
                    ->schema([
                        TextInput::make('titleField')
                            ->label('Title')
                            ->required()
                            ->maxLength(65)
                            ->columnSpanFull(),
                        Textarea::make('bodyField')
                            ->label('Body')
                            ->required()
                            ->rows(3)
                            ->maxLength(240)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
                Section::make('Audience')
                    ->schema([
                        Select::make('audience')
                            ->label('Recipients')
                            ->options([
                                'all_devices' => 'All customers with the app installed',
                                'recent_customers' => 'Customers who ordered recently',
                            ])
                            ->required()
                            ->native(false)
                            ->live(),
                        TextInput::make('recentDays')
                            ->label('Ordered within (days)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(365)
                            ->default(30)
                            ->required(fn (Get $get): bool => $get('audience') === 'recent_customers')
                            ->visible(fn (Get $get): bool => $get('audience') === 'recent_customers'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('Deep link')
                    ->description('Where the app opens when the customer taps the notification.')
                    ->schema([
                        Select::make('deepLinkTarget')
                            ->label('Open in app')
                            ->options([
                                'none' => 'App home only',
                                'on_sale' => 'Special offers (on sale products)',
                                'featured' => 'Featured products',
                                'product' => 'Specific product',
                            ])
                            ->required()
                            ->native(false)
                            ->live(),
                        Select::make('productSlug')
                            ->label('Product')
                            ->options(fn (): array => Product::query()
                                ->where('shop_id', $shopId)
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'slug')
                                ->all())
                            ->searchable()
                            ->required(fn (Get $get): bool => $get('deepLinkTarget') === 'product')
                            ->visible(fn (Get $get): bool => $get('deepLinkTarget') === 'product'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ])
            ->statePath('');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                EmbeddedSchema::make('form'),
            ]);
    }

    public function getHeading(): string|Htmlable
    {
        return 'Send mobile push';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('send')
                ->label('Send push')
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription(function (FcmNotificationService $fcm): string {
                    $shopId = app(ShopContext::class)->id();
                    $state = $this->form->getState();
                    $count = $fcm->estimateShopAudienceCount(
                        $shopId,
                        (string) ($state['audience'] ?? 'all_devices'),
                        (int) ($state['recentDays'] ?? 30),
                    );

                    return "This will queue a push notification for approximately {$count} customer(s).";
                })
                ->action(function (): void {
                    $state = $this->form->getState();
                    $shopId = app(ShopContext::class)->id();

                    $data = [
                        'type' => 'promo',
                        'target' => (string) $state['deepLinkTarget'],
                    ];

                    if ($state['deepLinkTarget'] === 'product' && ! empty($state['productSlug'])) {
                        $data['product_slug'] = (string) $state['productSlug'];
                    }

                    SendShopPushNotification::dispatch(
                        shopId: $shopId,
                        title: (string) $state['titleField'],
                        body: (string) $state['bodyField'],
                        data: $data,
                        audience: (string) $state['audience'],
                        recentDays: (int) ($state['recentDays'] ?? 30),
                    );

                    Notification::make()
                        ->title('Push queued')
                        ->body('The notification will be sent in the background.')
                        ->success()
                        ->send();
                }),
        ];
    }
}
