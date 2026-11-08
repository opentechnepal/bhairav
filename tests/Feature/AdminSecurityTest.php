<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\LowStockProductsWidget;
use App\Filament\Widgets\OrdersDashboardStats;
use App\Filament\Widgets\RecentOrdersWidget;
use App\Filament\Widgets\RevenueChartWidget;
use App\Models\Order;
use App\Models\Shop;
use App\Models\User;
use App\Support\ShopContext;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class AdminSecurityTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaultShop();
        $this->seedPermissionsAndRoles();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    protected function seedPermissionsAndRoles(): void
    {
        foreach ([
            'ViewAny:Order', 'View:Order',
            'ViewAny:Product', 'View:Product',
            'ViewAny:User', 'View:User', 'Create:User', 'Update:User', 'Delete:User',
        ] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web'])
            ->syncPermissions(Permission::all());

        Role::firstOrCreate(['name' => 'merchant', 'guard_name' => 'web'])
            ->syncPermissions(Permission::query()->where('name', 'like', '%:Order')->orWhere('name', 'like', '%:Product')->pluck('name'));

        Role::firstOrCreate(['name' => 'marketing', 'guard_name' => 'web'])
            ->syncPermissions(['ViewAny:Order', 'View:Order']);
    }

    protected function merchantForShop(Shop $shop): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('merchant');
        $user->shops()->attach($shop->id, ['role' => 'merchant']);

        return $user;
    }

    protected function marketingUserForShop(Shop $shop): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('marketing');
        $user->shops()->attach($shop->id, ['role' => 'marketing']);

        return $user;
    }

    protected function superAdminForShop(Shop $shop): User
    {
        $user = User::factory()->create([
            'is_admin' => true,
            'email_verified_at' => now(),
        ]);
        $user->assignRole('super_admin');
        $user->shops()->attach($shop->id, ['role' => 'super_admin']);

        return $user;
    }

    public function test_merchant_cannot_view_order_from_another_shop(): void
    {
        $shopA = Shop::where('slug', 'default')->first();
        $shopB = Shop::create([
            'slug' => 'other-shop',
            'name' => 'Other Shop',
            'shipping_flat_rate' => 100,
        ]);

        $merchant = $this->merchantForShop($shopA);
        app(ShopContext::class)->set($shopA);
        $this->actingAs($merchant);

        $foreignOrder = Order::create([
            'shop_id' => $shopB->id,
            'order_number' => 'ORD-FOREIGN',
            'status' => OrderStatus::Pending,
            'customer_name' => 'Foreign',
            'customer_email' => 'foreign@example.com',
            'customer_phone' => '9800000000',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Street',
            'subtotal' => 100,
            'shipping_amount' => 0,
            'total' => 100,
            'payment_gateway' => 'cod',
        ]);

        $this->assertFalse(OrderResource::canView($foreignOrder));
        $this->get('/admin/orders/'.$foreignOrder->id)->assertNotFound();
    }

    public function test_user_resource_lists_only_current_shop_team_members(): void
    {
        $shopA = Shop::where('slug', 'default')->first();
        $shopB = Shop::create([
            'slug' => 'other-shop',
            'name' => 'Other Shop',
            'shipping_flat_rate' => 100,
        ]);

        $superAdmin = $this->superAdminForShop($shopA);
        $shopBMember = User::factory()->create(['email' => 'shopb-staff@example.com', 'email_verified_at' => now()]);
        $shopBMember->assignRole('merchant');
        $shopBMember->shops()->attach($shopB->id, ['role' => 'merchant']);

        app(ShopContext::class)->set($shopA);
        $this->actingAs($superAdmin);

        $visibleIds = UserResource::getEloquentQuery()->pluck('id')->all();

        $this->assertContains($superAdmin->id, $visibleIds);
        $this->assertNotContains($shopBMember->id, $visibleIds);
    }

    public function test_marketing_user_sees_order_widgets_but_not_product_widgets(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        $marketing = $this->marketingUserForShop($shop);

        app(ShopContext::class)->set($shop);
        $this->actingAs($marketing);

        $this->assertTrue(OrderResource::canViewAny());
        $this->assertTrue(OrdersDashboardStats::canView());
        $this->assertTrue(RecentOrdersWidget::canView());
        $this->assertTrue(RevenueChartWidget::canView());
        $this->assertFalse(LowStockProductsWidget::canView());
    }

    public function test_unverified_staff_cannot_access_panel(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);
        $user->assignRole('merchant');

        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_legacy_parrot_path_returns_not_found(): void
    {
        $this->get('/parrot')->assertNotFound();
        $this->get('/parrot/login')->assertNotFound();
        $this->get('/parrot/products')->assertNotFound();
        $this->get('/parrot/users/create')->assertNotFound();
        $this->post('/parrot/login')->assertNotFound();
    }

    public function test_staff_panel_is_reachable_at_admin(): void
    {
        $this->get('/admin/login')->assertSuccessful();
        $this->get('/parrot')->assertNotFound();
    }

    public function test_customer_session_is_redirected_to_admin_login_instead_of_403(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        app(ShopContext::class)->set($shop);

        $customer = User::factory()->create([
            'email' => 'shopper@example.com',
            'is_admin' => false,
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($customer)->get('/admin/login');

        $response->assertRedirect('/admin/login');
        $this->assertGuest();
    }
}
