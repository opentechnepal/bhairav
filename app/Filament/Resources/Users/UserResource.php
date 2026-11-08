<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use App\Support\ShopContext;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationLabel = 'Team & accounts';

    protected static ?string $modelLabel = 'user';

    protected static ?string $pluralModelLabel = 'users';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 99;

    public static function canViewAny(): bool
    {
        return static::staffCanManageUsers() && parent::canViewAny();
    }

    public static function canCreate(): bool
    {
        return static::staffCanManageUsers() && parent::canCreate();
    }

    public static function canEdit(Model $record): bool
    {
        return static::staffCanManageUsers() && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return static::staffCanManageUsers() && parent::canDelete($record);
    }

    protected static function staffCanManageUsers(): bool
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return false;
        }

        return $user->hasRole('super_admin') || $user->isAdmin();
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $shopId = app(ShopContext::class)->id();

        if ($shopId === null) {
            return $query->whereRaw('0 = 1');
        }

        return $query->where(function (Builder $scoped) use ($shopId) {
            $scoped
                ->whereHas(
                    'shops',
                    fn (Builder $shopQuery) => $shopQuery->where('shops.id', $shopId),
                )
                ->orWhereHas(
                    'orders',
                    fn (Builder $orderQuery) => $orderQuery->where('shop_id', $shopId),
                );
        });
    }

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
