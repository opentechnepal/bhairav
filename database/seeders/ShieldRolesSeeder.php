<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ShieldRolesSeeder extends Seeder
{
    public function run(): void
    {
        $this->generatePermissions();
        $this->syncRoles();
    }

    public function generatePermissions(): void
    {
        Artisan::call('shield:generate', [
            '--all' => true,
            '--panel' => 'admin',
            '--no-interaction' => true,
        ]);
    }

    public function syncRoles(): void
    {
        if (Permission::count() === 0) {
            return;
        }

        $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $merchant = Role::firstOrCreate(['name' => 'merchant', 'guard_name' => 'web']);
        $marketing = Role::firstOrCreate(['name' => 'marketing', 'guard_name' => 'web']);

        $superAdmin->syncPermissions(Permission::all());

        $merchantPermissions = Permission::query()
            ->where(function ($query) {
                $query->where('name', 'like', '%_order%')
                    ->orWhere('name', 'like', '%_product%')
                    ->orWhere('name', 'like', '%_category%')
                    ->orWhere('name', 'like', '%_coupon%');
            })
            ->where('name', 'not like', '%_shop%')
            ->where('name', 'not like', '%_shipping_zone%')
            ->where('name', 'not like', '%_role%')
            ->where('name', 'not like', '%_permission%')
            ->pluck('name');

        $merchant->syncPermissions($merchantPermissions);

        $marketingPermissions = Permission::query()
            ->where(function ($query) {
                $query->where('name', 'like', '%:MarketingContact')
                    ->orWhere('name', 'like', '%:MarketingCampaign')
                    ->orWhere('name', 'View:SalesAnalytics')
                    ->orWhere('name', 'View:SendMobilePush')
                    ->orWhereIn('name', ['ViewAny:Order', 'View:Order']);
            })
            ->pluck('name');

        if ($marketingPermissions->isNotEmpty()) {
            $marketing->syncPermissions($marketingPermissions);
        }

        User::where('email', 'admin@bhairav.test')->each(
            fn (User $user) => $user->assignRole('super_admin'),
        );

        User::where('email', 'marketing@bhairav.test')->each(
            fn (User $user) => $user->assignRole('marketing'),
        );
    }
}
