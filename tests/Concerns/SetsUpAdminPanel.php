<?php

namespace Tests\Concerns;

use App\Models\Shop;
use App\Models\User;
use App\Support\ShopContext;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

trait SetsUpAdminPanel
{
    protected function setUpAdminPanel(): void
    {
        $this->seedDefaultShop();
        $this->seedFilamentPermissions();

        $shop = Shop::query()->where('slug', 'default')->firstOrFail();

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@nepalshop.test'],
            [
                'name' => 'Admin Test',
                'phone' => '9801000001',
                'password' => Hash::make('password'),
            ],
        );

        $admin->forceFill([
            'is_admin' => true,
            'email_verified_at' => now(),
        ])->save();

        $admin->shops()->syncWithoutDetaching([$shop->id => ['role' => 'super_admin']]);
        $admin->assignRole('super_admin');

        app(ShopContext::class)->set($shop);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    protected function seedFilamentPermissions(): void
    {
        $resources = [
            'Category',
            'Product',
            'ShopPopupAd',
            'ShopHeroSlide',
            'Order',
            'MarketingContact',
            'MarketingCampaign',
            'Coupon',
            'Shop',
            'ShippingZone',
            'ShopPage',
            'User',
        ];

        $actions = [
            'ViewAny', 'View', 'Create', 'Update', 'Delete',
            'DeleteAny', 'Restore', 'RestoreAny', 'ForceDelete', 'ForceDeleteAny',
            'Replicate', 'Reorder',
        ];

        foreach ($resources as $resource) {
            foreach ($actions as $action) {
                Permission::firstOrCreate([
                    'name' => "{$action}:{$resource}",
                    'guard_name' => 'web',
                ]);
            }
        }

        Permission::firstOrCreate(['name' => 'View:SalesAnalytics', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'View:SendMobilePush', 'guard_name' => 'web']);

        $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $merchant = Role::firstOrCreate(['name' => 'merchant', 'guard_name' => 'web']);
        $marketing = Role::firstOrCreate(['name' => 'marketing', 'guard_name' => 'web']);

        $superAdmin->syncPermissions(Permission::all());

        $merchant->syncPermissions(
            Permission::query()
                ->where(function ($query) {
                    $query->where('name', 'like', '%:Order')
                        ->orWhere('name', 'like', '%:Product')
                        ->orWhere('name', 'like', '%:Category')
                        ->orWhere('name', 'like', '%:Coupon');
                })
                ->pluck('name'),
        );

        $marketing->syncPermissions(
            Permission::query()
                ->where(function ($query) {
                    $query->where('name', 'like', '%:MarketingContact')
                        ->orWhere('name', 'like', '%:MarketingCampaign')
                        ->orWhere('name', 'View:SalesAnalytics')
                        ->orWhere('name', 'View:SendMobilePush')
                        ->orWhereIn('name', ['ViewAny:Order', 'View:Order']);
                })
                ->pluck('name'),
        );
    }

    protected function adminUser(): User
    {
        return User::query()->where('email', 'admin@nepalshop.test')->firstOrFail();
    }

    protected function defaultShop(): Shop
    {
        return Shop::query()->where('slug', 'default')->firstOrFail();
    }
}
