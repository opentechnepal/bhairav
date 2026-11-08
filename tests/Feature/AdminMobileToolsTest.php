<?php

namespace Tests\Feature;

use App\Enums\CouponType;
use App\Filament\Pages\SendMobilePush;
use App\Filament\Resources\Coupons\Pages\CreateCoupon;
use App\Filament\Resources\Coupons\Pages\EditCoupon;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Jobs\SendShopPushNotification;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Support\ShopContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SeedsDefaultShop;
use Tests\Concerns\SetsUpAdminPanel;
use Tests\TestCase;

class AdminMobileToolsTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop, SetsUpAdminPanel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpAdminPanel();
    }

    public function test_super_admin_can_crud_coupon(): void
    {
        $this->actingAs($this->adminUser());
        $code = 'SAVE'.now()->format('is');

        Livewire::test(CreateCoupon::class)
            ->set('data.code', $code)
            ->set('data.type', CouponType::Percentage->value)
            ->set('data.value', 15)
            ->set('data.min_order_amount', 500)
            ->set('data.is_active', true)
            ->call('create')
            ->assertHasNoFormErrors();

        $coupon = Coupon::query()->where('code', strtoupper($code))->first();
        $this->assertNotNull($coupon);
        $this->assertSame($this->defaultShop()->id, $coupon->shop_id);

        Livewire::test(EditCoupon::class, ['record' => $coupon->getRouteKey()])
            ->set('data.value', 20)
            ->call('save')
            ->assertHasNoFormErrors();

        $coupon->refresh();
        $this->assertSame('20.00', $coupon->value);

        Livewire::test(EditCoupon::class, ['record' => $coupon->getRouteKey()])
            ->callAction('delete');

        $this->assertNull(Coupon::query()->find($coupon->id));
    }

    public function test_bulk_put_on_sale_sets_compare_price_from_percent(): void
    {
        $this->actingAs($this->adminUser());
        $shopId = $this->defaultShop()->id;

        $product = Product::create([
            'shop_id' => $shopId,
            'name' => 'Bulk Sale Game',
            'slug' => 'bulk-sale-game',
            'price' => 1000,
            'stock_quantity' => 5,
        ]);

        Livewire::test(ListProducts::class)
            ->callTableBulkAction('putOnSale', [$product], data: [
                'mode' => 'percent',
                'percent' => 20,
            ]);

        $product->refresh();
        $this->assertSame('1250.00', $product->compare_price);
        $this->assertSame('1000.00', $product->price);
    }

    public function test_bulk_remove_sale_clears_compare_price(): void
    {
        $this->actingAs($this->adminUser());
        $shopId = $this->defaultShop()->id;

        $product = Product::create([
            'shop_id' => $shopId,
            'name' => 'Clear Sale Game',
            'slug' => 'clear-sale-game',
            'price' => 800,
            'compare_price' => 1000,
            'stock_quantity' => 3,
        ]);

        Livewire::test(ListProducts::class)
            ->callTableBulkAction('removeSale', [$product]);

        $product->refresh();
        $this->assertNull($product->compare_price);
    }

    public function test_send_mobile_push_page_queues_broadcast_job(): void
    {
        Bus::fake();
        $this->actingAs($this->adminUser());

        Livewire::test(SendMobilePush::class)
            ->set('titleField', 'Weekend sale')
            ->set('bodyField', 'New deals are live in the app.')
            ->set('audience', 'all_devices')
            ->set('deepLinkTarget', 'on_sale')
            ->callAction('send');

        Bus::assertDispatched(SendShopPushNotification::class, function (SendShopPushNotification $job): bool {
            return $job->title === 'Weekend sale'
                && $job->data['type'] === 'promo'
                && $job->data['target'] === 'on_sale';
        });
    }

    public function test_super_admin_can_load_coupons_and_mobile_push_pages(): void
    {
        $this->actingAs($this->adminUser());

        $this->get('/admin/coupons')->assertSuccessful();
        $this->get('/admin/coupons/create')->assertSuccessful();
        $this->get('/admin/send-mobile-push')->assertSuccessful();
    }

    public function test_merchant_cannot_edit_coupon_from_another_shop(): void
    {
        $shopA = $this->defaultShop();
        $shopB = Shop::create([
            'slug' => 'foreign-coupon-shop',
            'name' => 'Foreign Coupon Shop',
            'shipping_flat_rate' => 100,
        ]);

        $foreignCoupon = Coupon::create([
            'shop_id' => $shopB->id,
            'code' => 'FOREIGN10',
            'type' => CouponType::Percentage,
            'value' => 10,
            'is_active' => true,
        ]);

        $merchant = $this->merchantUserForShop($shopA);
        app(ShopContext::class)->set($shopA);
        $this->actingAs($merchant);

        $this->get('/admin/coupons/'.$foreignCoupon->id.'/edit')->assertNotFound();
    }

    public function test_merchant_cannot_access_send_mobile_push_page(): void
    {
        $shop = $this->defaultShop();
        $merchant = $this->merchantUserForShop($shop);

        app(ShopContext::class)->set($shop);
        $this->actingAs($merchant);

        $this->get('/admin/send-mobile-push')->assertForbidden();
    }

    public function test_marketing_user_can_access_send_mobile_push_page(): void
    {
        $shop = $this->defaultShop();
        $marketing = $this->marketingUserForShop($shop);

        app(ShopContext::class)->set($shop);
        $this->actingAs($marketing);

        $this->get('/admin/send-mobile-push')->assertSuccessful();
    }

    public function test_coupon_create_sets_shop_id_from_context_not_request(): void
    {
        $shopA = $this->defaultShop();
        $shopB = Shop::create([
            'slug' => 'coupon-inject-shop',
            'name' => 'Coupon Inject Shop',
            'shipping_flat_rate' => 100,
        ]);

        app(ShopContext::class)->set($shopA);
        $this->actingAs($this->adminUser());

        $code = 'SCOPED'.now()->format('is');

        Livewire::test(CreateCoupon::class)
            ->set('data.code', $code)
            ->set('data.type', CouponType::Fixed->value)
            ->set('data.value', 50)
            ->set('data.is_active', true)
            ->call('create')
            ->assertHasNoFormErrors();

        $coupon = Coupon::query()->where('code', strtoupper($code))->firstOrFail();
        $this->assertSame($shopA->id, $coupon->shop_id);
        $this->assertNotSame($shopB->id, $coupon->shop_id);
        $this->assertSame(0, $coupon->used_count);
    }

    protected function merchantUserForShop(Shop $shop): User
    {
        foreach (['ViewAny:Coupon', 'View:Coupon', 'Create:Coupon', 'Update:Coupon'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'merchant', 'guard_name' => 'web']);
        $role->givePermissionTo(['ViewAny:Coupon', 'View:Coupon', 'Create:Coupon', 'Update:Coupon']);

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);
        $user->assignRole('merchant');
        $user->shops()->attach($shop->id, ['role' => 'merchant']);

        return $user;
    }

    protected function marketingUserForShop(Shop $shop): User
    {
        Permission::firstOrCreate(['name' => 'View:SendMobilePush', 'guard_name' => 'web']);

        $role = Role::firstOrCreate(['name' => 'marketing', 'guard_name' => 'web']);
        $role->givePermissionTo(['View:SendMobilePush']);

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);
        $user->assignRole('marketing');
        $user->shops()->attach($shop->id, ['role' => 'marketing']);

        return $user;
    }
}
