<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Support\PanelUserSync;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('roles.name')
                    ->label('Roles')
                    ->badge()
                    ->placeholder('Customer')
                    ->formatStateUsing(fn (?string $state): string => $state ? str_replace('_', ' ', $state) : 'Customer'),
                IconColumn::make('is_banned')
                    ->label('Status')
                    ->boolean()
                    ->trueIcon('heroicon-o-no-symbol')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success')
                    ->getStateUsing(fn (User $record): bool => $record->isBanned())
                    ->tooltip(fn (User $record): ?string => $record->isBanned() ? ($record->ban_reason ?: 'Account disabled') : null),
                IconColumn::make('email_verified_at')
                    ->label('Verified')
                    ->boolean()
                    ->getStateUsing(fn (User $record): bool => $record->hasVerifiedEmail()),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('roles')
                    ->relationship('roles', 'name')
                    ->options(UserForm::panelRoleOptions()),
                TernaryFilter::make('verified')
                    ->label('Email verified')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('email_verified_at'),
                        false: fn ($query) => $query->whereNull('email_verified_at'),
                    ),
                TernaryFilter::make('banned')
                    ->label('Account status')
                    ->placeholder('All accounts')
                    ->trueLabel('Banned only')
                    ->falseLabel('Active only')
                    ->queries(
                        true: fn ($query) => $query->where('is_banned', true),
                        false: fn ($query) => $query->where('is_banned', false),
                    ),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('banAccount')
                    ->label('Disable account')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn (User $record): bool => ! $record->isBanned() && ! $record->hasRole('super_admin'))
                    ->requiresConfirmation()
                    ->form([
                        Textarea::make('ban_reason')
                            ->label('Reason (optional, staff only)')
                            ->rows(2),
                    ])
                    ->action(function (User $record, array $data): void {
                        $record->forceFill([
                            'is_banned' => true,
                            'ban_reason' => $data['ban_reason'] ?? null,
                        ])->save();

                        Notification::make()
                            ->title('Account disabled')
                            ->body("{$record->email} can no longer log in or place orders.")
                            ->warning()
                            ->send();
                    }),
                Action::make('unbanAccount')
                    ->label('Re-enable account')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (User $record): bool => $record->isBanned())
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        $record->forceFill([
                            'is_banned' => false,
                            'ban_reason' => null,
                        ])->save();

                        Notification::make()
                            ->title('Account re-enabled')
                            ->body("{$record->email} can sign in again.")
                            ->success()
                            ->send();
                    }),
                Action::make('verifyEmail')
                    ->label('Verify email')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (User $record): bool => ! $record->hasVerifiedEmail())
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        $record->markEmailAsVerified();

                        Notification::make()
                            ->title('Email verified')
                            ->body("{$record->email} has been marked as verified.")
                            ->success()
                            ->send();
                    }),
                DeleteAction::make()
                    ->before(function (User $record): void {
                        PanelUserSync::assertCanDelete($record, auth()->user());
                    }),
            ]);
    }
}
