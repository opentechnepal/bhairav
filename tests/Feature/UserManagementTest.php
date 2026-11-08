<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Support\PanelUserSync;
use App\Filament\Resources\Users\UserResource;
use App\Models\Shop;
use App\Models\User;
use App\Support\ShopContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaultShop();

        foreach ([
            'ViewAny:User',
            'View:User',
            'Create:User',
            'Update:User',
            'Delete:User',
        ] as $permission) {
            Permission::create(['name' => $permission, 'guard_name' => 'web']);
        }

        Role::create(['name' => 'super_admin', 'guard_name' => 'web'])
            ->givePermissionTo(Permission::all());

        Role::create(['name' => 'merchant', 'guard_name' => 'web']);
        Role::create(['name' => 'marketing', 'guard_name' => 'web']);
    }

    protected function superAdmin(): User
    {
        $user = User::factory()->create([
            'is_admin' => true,
            'email_verified_at' => now(),
        ]);
        $user->assignRole('super_admin');
        $shop = Shop::where('slug', 'default')->first();
        $user->shops()->attach($shop->id, ['role' => 'super_admin']);

        return $user;
    }

    protected function marketingUser(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('marketing');

        return $user;
    }

    public function test_super_admin_can_access_user_management(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        app(ShopContext::class)->set($shop);

        $user = $this->superAdmin();
        $this->actingAs($user);

        $this->assertTrue(UserResource::canViewAny());
        $this->assertTrue($user->can('Create:User'));
    }

    public function test_marketing_user_cannot_access_user_management(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        app(ShopContext::class)->set($shop);

        $user = $this->marketingUser();
        $this->actingAs($user);

        $this->assertFalse(UserResource::canViewAny());
        $this->assertFalse($user->can('Create:User'));
    }

    public function test_super_admin_can_create_merchant_account(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        app(ShopContext::class)->set($shop);

        $merchant = User::factory()->make([
            'email' => 'merchant@example.test',
        ]);

        $user = User::create([
            'name' => $merchant->name,
            'email' => $merchant->email,
            'password' => 'Password1!',
            'email_verified_at' => now(),
        ]);

        PanelUserSync::sync($user, ['merchant']);

        $user->refresh();

        $this->assertTrue($user->hasRole('merchant'));
        $this->assertFalse($user->isAdmin());
        $this->assertTrue(
            $user->shops()->where('shops.id', $shop->id)->wherePivot('role', 'merchant')->exists()
        );
    }

    public function test_cannot_delete_own_account(): void
    {
        $user = $this->superAdmin();

        $this->expectException(ValidationException::class);

        PanelUserSync::assertCanDelete($user, $user);
    }

    public function test_cannot_delete_last_super_admin(): void
    {
        $superAdmin = $this->superAdmin();
        $actor = User::factory()->create(['email_verified_at' => now()]);

        $this->expectException(ValidationException::class);

        PanelUserSync::assertCanDelete($superAdmin, $actor);
    }

    public function test_cannot_remove_last_super_admin_role(): void
    {
        $superAdmin = $this->superAdmin();

        $this->expectException(ValidationException::class);

        PanelUserSync::assertCanChangeSuperAdminRoles($superAdmin, ['merchant']);
    }
}
