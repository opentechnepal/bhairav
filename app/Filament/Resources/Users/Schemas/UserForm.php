<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Resources\Users\Support\PanelUserSync;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Account')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->tel()
                            ->maxLength(20),
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->rule(Password::defaults())
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->confirmed(),
                        TextInput::make('password_confirmation')
                            ->password()
                            ->revealable()
                            ->dehydrated(false)
                            ->required(fn (Get $get, string $operation): bool => $operation === 'create' || filled($get('password'))),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('Storefront access')
                    ->description('Disable scam or abusive accounts. Banned users cannot log in, checkout, or use the mobile app.')
                    ->schema([
                        Toggle::make('is_banned')
                            ->label('Account disabled (banned)')
                            ->default(false)
                            ->live(),
                        Textarea::make('ban_reason')
                            ->label('Ban note (staff only)')
                            ->placeholder('e.g. chargeback fraud, abusive messages')
                            ->rows(2)
                            ->visible(fn (Get $get): bool => (bool) $get('is_banned')),
                    ])
                    ->columns(1)
                    ->columnSpanFull(),
                Section::make('Admin access')
                    ->description('Assign panel roles for store staff. Leave empty for storefront customers only.')
                    ->schema([
                        Select::make('panel_roles')
                            ->label('Panel roles')
                            ->multiple()
                            ->options([
                                'super_admin' => 'Super admin — full store control',
                                'merchant' => 'Merchant — catalog, orders, settings',
                                'marketing' => 'Marketing — CRM, campaigns, analytics',
                            ])
                            ->default([])
                            ->helperText('Roles control Filament access and permissions.'),
                        Toggle::make('email_verified')
                            ->label('Email verified')
                            ->default(true),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    /**
     * @return list<string>
     */
    public static function panelRoleOptions(): array
    {
        return array_combine(PanelUserSync::PANEL_ROLES, [
            'Super admin',
            'Merchant',
            'Marketing',
        ]);
    }
}
