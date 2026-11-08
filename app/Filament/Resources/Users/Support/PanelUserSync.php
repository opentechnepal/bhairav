<?php

namespace App\Filament\Resources\Users\Support;

use App\Models\User;
use App\Support\ShopContext;
use Illuminate\Validation\ValidationException;

class PanelUserSync
{
    /** @var list<string> */
    public const PANEL_ROLES = ['super_admin', 'merchant', 'marketing'];

    /**
     * @param  list<string>  $panelRoles
     */
    public static function sync(User $user, array $panelRoles): void
    {
        $panelRoles = array_values(array_intersect($panelRoles, self::PANEL_ROLES));

        $user->syncRoles($panelRoles);

        $user->forceFill([
            'is_admin' => in_array('super_admin', $panelRoles, true),
        ])->save();

        self::syncShopMembership($user, $panelRoles);
    }

    /**
     * @param  list<string>  $panelRoles
     */
    public static function syncShopMembership(User $user, array $panelRoles): void
    {
        $shopId = app(ShopContext::class)->id();

        if ($shopId === null) {
            return;
        }

        if ($panelRoles === []) {
            $user->shops()->syncWithoutDetaching([
                $shopId => ['role' => 'customer'],
            ]);

            return;
        }

        $user->shops()->syncWithoutDetaching([
            $shopId => ['role' => self::resolveShopPivotRole($panelRoles)],
        ]);
    }

    /**
     * @param  list<string>  $newPanelRoles
     */
    public static function assertCanChangeSuperAdminRoles(User $target, array $newPanelRoles): void
    {
        if (! $target->hasRole('super_admin')) {
            return;
        }

        if (in_array('super_admin', $newPanelRoles, true)) {
            return;
        }

        if (User::role('super_admin')->count() <= 1) {
            throw ValidationException::withMessages([
                'panel_roles' => 'At least one super admin is required.',
            ]);
        }
    }

    public static function assertCanDelete(User $target, User $actor): void
    {
        if ($target->is($actor)) {
            throw ValidationException::withMessages([
                'user' => 'You cannot delete your own account.',
            ]);
        }

        if ($target->hasRole('super_admin') && User::role('super_admin')->count() <= 1) {
            throw ValidationException::withMessages([
                'user' => 'You cannot delete the last super admin.',
            ]);
        }
    }

    /**
     * @param  list<string>  $roles
     */
    private static function resolveShopPivotRole(array $roles): string
    {
        foreach (self::PANEL_ROLES as $priority) {
            if (in_array($priority, $roles, true)) {
                return $priority;
            }
        }

        return 'merchant';
    }
}
