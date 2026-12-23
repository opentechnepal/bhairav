<?php

namespace App\Filament\Resources\Shops\Schemas;

use App\Enums\ManualPaymentMethodType;
use App\Enums\ShopStoreMode;
use App\Models\Shop;
use App\Models\User;
use App\Services\ShopBrandingService;
use App\Support\ShopSocialLinks;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class ShopForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Store settings')
                    ->tabs([
                        Tab::make('Store')
                            ->schema(self::storeTabSchema()),
                        Tab::make('Branding')
                            ->schema(self::brandingTabSchema()),
                        Tab::make('Payments')
                            ->schema(self::paymentsTabSchema()),
                        Tab::make('Shipping & contact')
                            ->schema(self::shippingContactTabSchema()),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    /** @return array<int, mixed> */
    private static function storeTabSchema(): array
    {
        return [
            TextInput::make('slug')
                ->required()
                ->dehydratedWhenHidden()
                ->visible(fn (): bool => self::userIsAdvancedAdmin()),
            TextInput::make('name')
                ->required()
                ->maxLength(255),
            TextInput::make('tagline')
                ->maxLength(255),
            TextInput::make('domain')
                ->maxLength(255)
                ->placeholder('shop.example.com')
                ->helperText('Custom hostname without https:// — must point to this server. Leave empty to use the default shop URL.')
                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state)
                    ? strtolower(preg_replace('#^https?://#', '', trim($state)) ?? '')
                    : null)
                ->dehydratedWhenHidden()
                ->visible(fn (): bool => self::userIsAdvancedAdmin()),
            Select::make('store_mode')
                ->label('Store mode')
                ->options(ShopStoreMode::class)
                ->required()
                ->default(ShopStoreMode::FullStore)
                ->native(false)
                ->helperText('Catalog / showcase hides cart and checkout; customers inquire via WhatsApp or email.'),
            Toggle::make('show_prices')
                ->label('Show product prices')
                ->default(true)
                ->helperText('Turn off for “price on request” showcase sites.'),
            Toggle::make('is_active')
                ->label('Store is live')
                ->helperText('When off, customers cannot browse or checkout.')
                ->default(true)
                ->dehydratedWhenHidden(),
            Textarea::make('meta_description')
                ->label('SEO description')
                ->rows(2)
                ->maxLength(500)
                ->columnSpanFull(),
            Textarea::make('footer_text')
                ->rows(3)
                ->columnSpanFull(),
        ];
    }

    /** @return array<int, mixed> */
    private static function brandingTabSchema(): array
    {
        return [
            self::brandingImageUpload('logo_path', 'shops/logos', 'Logo'),
            self::brandingImageUpload('favicon_path', 'shops/favicons', 'Favicon'),
            self::brandingImageUpload('hero_image_path', 'shops/heroes', 'Homepage hero image')
                ->columnSpanFull(),
            ColorPicker::make('primary_color')
                ->required()
                ->default('#2563eb'),
            ColorPicker::make('secondary_color')
                ->required()
                ->default('#1e40af'),
            ColorPicker::make('accent_color')
                ->required()
                ->default('#f59e0b'),
            Select::make('theme_key')
                ->label('Storefront theme')
                ->options([
                    'default' => 'Default',
                    'modern' => 'Modern',
                    'minimal' => 'Minimal',
                ])
                ->required()
                ->default('default')
                ->dehydratedWhenHidden()
                ->visible(fn (): bool => self::userIsAdvancedAdmin()),
        ];
    }

    /** @return array<int, mixed> */
    private static function paymentsTabSchema(): array
    {
        return [
            Section::make('Catalog mode')
                ->description('Payment options are hidden while the store is in catalog / showcase mode. Open the Store tab and set Store mode to “Full online store (cart & checkout)” to enable payments.')
                ->visible(fn (Get $get): bool => ! self::isFullStoreMode($get))
                ->schema([]),
            Section::make('Online payments')
                ->description('API keys stay in server configuration (.env). These toggles control which options customers see at checkout.')
                ->visible(fn (Get $get): bool => self::isFullStoreMode($get))
                ->schema([
                    Toggle::make('esewa_enabled')
                        ->label('eSewa')
                        ->helperText('Show eSewa as a checkout payment option.')
                        ->required(),
                    Toggle::make('imepay_enabled')
                        ->label('IME Pay')
                        ->helperText('Stubbed until merchant credentials are configured. Keep off for launch.')
                        ->default(false),
                    Toggle::make('khalti_enabled')
                        ->label('Khalti')
                        ->helperText('Optional — keep off unless Khalti credentials are configured.')
                        ->required(),
                    Toggle::make('cod_enabled')
                        ->label('Cash on delivery')
                        ->helperText('Let customers pay when the order is delivered.')
                        ->required(),
                ])
                ->columns(2)
                ->columnSpanFull(),
            Section::make('QR & manual payments')
                ->description('Let customers pay by scanning your QR code (eSewa, Khalti, Fonepay, bank app, etc.). Turn on the toggle below, upload your QR image, and add wallet or bank details.')
                ->visible(fn (Get $get): bool => self::isFullStoreMode($get))
                ->schema([
                    Toggle::make('manual_payment_enabled')
                        ->label('Enable QR / manual payments')
                        ->helperText('Shows “Pay via QR” at checkout. You must upload a QR image or add account details below.')
                        ->live(),
                    TextInput::make('manual_payment_label')
                        ->label('Checkout option label')
                        ->placeholder('Pay via QR / Bank transfer')
                        ->maxLength(255)
                        ->visible(fn (Get $get): bool => (bool) $get('manual_payment_enabled')),
                    Textarea::make('manual_payment_instructions')
                        ->label('General payment note')
                        ->helperText('Shown above the QR on checkout (e.g. “Use your order number as payment reference”).')
                        ->rows(2)
                        ->columnSpanFull()
                        ->visible(fn (Get $get): bool => (bool) $get('manual_payment_enabled')),
                    Section::make('Main QR payment')
                        ->description('Upload the QR code customers scan to pay you. Add eSewa/Khalti ID or bank account details so they can pay manually too.')
                        ->visible(fn (Get $get): bool => (bool) $get('manual_payment_enabled'))
                        ->schema([
                            self::publicImageUpload('manual_payment_qr_path', 'shops/manual-qr')
                                ->label('QR code image')
                                ->helperText('Upload your eSewa, Khalti, Fonepay, or bank QR. JPG/PNG, max 5 MB. Click Save after upload.')
                                ->dehydrateStateUsing(fn (mixed $state): ?string => Shop::normalizeImagePath($state))
                                ->columnSpanFull(),
                            TextInput::make('manual_payment_wallet_id')
                                ->label('eSewa / Khalti ID or mobile number')
                                ->placeholder('e.g. 9801234567 or merchant ID')
                                ->maxLength(255)
                                ->helperText('Shown to customers alongside the QR for wallet payments.'),
                            TextInput::make('manual_payment_bank_name')
                                ->label('Bank name')
                                ->maxLength(255)
                                ->placeholder('e.g. NIC Asia'),
                            TextInput::make('manual_payment_account_name')
                                ->label('Account holder name')
                                ->maxLength(255),
                            TextInput::make('manual_payment_account_number')
                                ->label('Bank account number')
                                ->maxLength(255),
                            TextInput::make('manual_payment_branch')
                                ->label('Branch')
                                ->maxLength(255),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                    Repeater::make('manualPaymentMethods')
                        ->relationship('manualPaymentMethods')
                        ->label('More payment methods (optional)')
                        ->helperText('Add extra QR codes if you accept multiple wallets or banks. When you add any method here, only these methods are shown at checkout—not the main QR above.')
                        ->schema(self::manualPaymentMethodRepeaterSchema())
                        ->columns(2)
                        ->defaultItems(0)
                        ->addActionLabel('Add another QR / wallet')
                        ->reorderable()
                        ->orderColumn('sort_order')
                        ->collapsible()
                        ->collapsed()
                        ->itemLabel(fn (array $state): ?string => $state['label'] ?? ManualPaymentMethodType::tryFrom((string) ($state['type'] ?? ''))?->getLabel())
                        ->visible(fn (Get $get): bool => (bool) $get('manual_payment_enabled'))
                        ->columnSpanFull(),
                ])
                ->columns(2)
                ->columnSpanFull(),
        ];
    }

    /** @return array<int, mixed> */
    private static function manualPaymentMethodRepeaterSchema(): array
    {
        return [
            Select::make('type')
                ->label('Payment type')
                ->options(ManualPaymentMethodType::class)
                ->default(ManualPaymentMethodType::Esewa)
                ->required()
                ->live(),
            TextInput::make('label')
                ->label('Display name')
                ->required()
                ->maxLength(255)
                ->placeholder('e.g. Shop eSewa, NIC Asia Bank'),
            Toggle::make('is_enabled')
                ->label('Enabled')
                ->default(true),
            self::publicImageUpload('qr_path', 'shops/manual-qr')
                ->label('QR code image')
                ->helperText('Upload the QR customers scan to pay. JPG/PNG, max 5 MB.')
                ->dehydrateStateUsing(fn (mixed $state): ?string => Shop::normalizeImagePath($state))
                ->columnSpanFull(),
            TextInput::make('wallet_id')
                ->label(fn (Get $get): string => ManualPaymentMethodType::tryFrom((string) $get('type'))?->walletIdLabel() ?? 'Wallet / ID number')
                ->maxLength(255)
                ->visible(fn (Get $get): bool => ManualPaymentMethodType::tryFrom((string) $get('type'))?->showsWalletId() ?? false),
            TextInput::make('bank_name')
                ->label('Bank name')
                ->maxLength(255)
                ->visible(fn (Get $get): bool => ManualPaymentMethodType::tryFrom((string) $get('type'))?->showsBankFields() ?? false),
            TextInput::make('account_name')
                ->label('Account holder name')
                ->maxLength(255)
                ->visible(fn (Get $get): bool => ManualPaymentMethodType::tryFrom((string) $get('type'))?->showsBankFields() ?? false),
            TextInput::make('account_number')
                ->label('Account number')
                ->maxLength(255)
                ->visible(fn (Get $get): bool => ManualPaymentMethodType::tryFrom((string) $get('type'))?->showsBankFields() ?? false),
            TextInput::make('branch')
                ->label('Branch')
                ->maxLength(255)
                ->visible(fn (Get $get): bool => ManualPaymentMethodType::tryFrom((string) $get('type'))?->showsBankFields() ?? false),
            Textarea::make('instructions')
                ->label('Extra instructions for this method')
                ->rows(2)
                ->columnSpanFull(),
        ];
    }

    /** @return array<int, mixed> */
    private static function shippingContactTabSchema(): array
    {
        return [
            TextInput::make('shipping_flat_rate')
                ->label('Default flat shipping rate')
                ->required()
                ->numeric()
                ->prefix('Rs.')
                ->default(100.0)
                ->helperText('Used when no shipping zone matches the customer address. Configure province/district rates under Settings → Shipping zones.'),
            TextInput::make('support_email')
                ->email()
                ->maxLength(255),
            TextInput::make('support_phone')
                ->tel()
                ->maxLength(255),
            TextInput::make('inquiry_whatsapp')
                ->label('WhatsApp contact number')
                ->tel()
                ->maxLength(20)
                ->placeholder('9779801122334')
                ->helperText('Powers the floating WhatsApp contact button and product inquiries. Include country code (e.g. 9779801122334) — 10-digit Nepal mobile numbers auto-prefix 977. Falls back to support phone if empty.'),
            Section::make('Social media')
                ->description('Optional profile URLs. Leave blank to hide that icon in the storefront footer.')
                ->schema(self::socialLinksSchema())
                ->columns(2)
                ->columnSpanFull(),
        ];
    }

    /** @return array<int, mixed> */
    private static function socialLinksSchema(): array
    {
        $fields = [];

        foreach (ShopSocialLinks::PLATFORMS as $platform => $label) {
            $fields[] = TextInput::make("social_links.{$platform}")
                ->label($label)
                ->placeholder('https://')
                ->maxLength(500)
                ->url()
                ->rules(['nullable', 'url', 'regex:/^https?:\/\//i'])
                ->dehydrateStateUsing(fn (?string $state): ?string => filled($state)
                    ? ShopSocialLinks::normalizeUrl($state)
                    : null);
        }

        return $fields;
    }

    private static function brandingImageUpload(string $name, string $directory, string $label): FileUpload
    {
        return self::publicImageUpload($name, $directory)
            ->label($label)
            ->helperText(ShopBrandingService::helperText($name))
            ->dehydrateStateUsing(fn (mixed $state): ?string => Shop::normalizeImagePath($state));
    }

    private static function publicImageUpload(string $name, string $directory): FileUpload
    {
        return FileUpload::make($name)
            ->image()
            ->disk('public')
            ->directory($directory)
            ->visibility('public')
            ->maxSize(5120)
            ->panelLayout('compact')
            ->imagePreviewHeight('160')
            ->loadingIndicatorPosition('center bottom')
            ->uploadProgressIndicatorPosition('center bottom');
    }

    private static function userIsAdvancedAdmin(): bool
    {
        $user = Auth::user();

        return $user instanceof User && ($user->isAdmin() || $user->hasRole('super_admin'));
    }

    private static function isFullStoreMode(Get $get): bool
    {
        $mode = $get('store_mode') ?? ShopStoreMode::FullStore;

        if ($mode instanceof ShopStoreMode) {
            return $mode === ShopStoreMode::FullStore;
        }

        return ShopStoreMode::tryFrom((string) $mode) === ShopStoreMode::FullStore;
    }
}
