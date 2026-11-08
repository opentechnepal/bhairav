<?php

namespace Tests\Feature;

use App\Enums\CouponType;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Filament\Pages\SalesAnalytics;
use App\Filament\Pages\SendMobilePush;
use App\Filament\Resources\Coupons\Pages\CreateCoupon;
use App\Filament\Resources\Coupons\Pages\EditCoupon;
use App\Filament\Resources\Marketing\MarketingCampaignResource;
use App\Filament\Resources\Marketing\MarketingContactResource;
use App\Filament\Resources\Marketing\Pages\CreateMarketingCampaign;
use App\Filament\Resources\Marketing\Pages\CreateMarketingContact;
use App\Filament\Resources\Marketing\Pages\EditMarketingCampaign;
use App\Filament\Resources\Marketing\Pages\EditMarketingContact;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\PopupAds\Pages\CreatePopupAd;
use App\Filament\Resources\PopupAds\Pages\EditPopupAd;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\ShippingZones\Pages\CreateShippingZone;
use App\Filament\Resources\ShippingZones\Pages\EditShippingZone;
use App\Filament\Resources\ShopPages\Pages\CreateShopPage;
use App\Filament\Resources\ShopPages\Pages\EditShopPage;
use App\Filament\Resources\Shops\Pages\EditShop;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\UserResource;
use App\Jobs\SendShopPushNotification;
use App\Models\Coupon;
use App\Models\MarketingCampaign;
use App\Models\MarketingContact;
use App\Models\Order;
use App\Models\ShippingZone;
use App\Models\Shop;
use App\Models\ShopPage;
use App\Models\ShopPopupAd;
use App\Models\User;
use App\Support\ShopContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SeedsDefaultShop;
use Tests\Concerns\SetsUpAdminPanel;
use Tests\TestCase;

class AdminPanelCrudTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop, SetsUpAdminPanel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpAdminPanel();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function superAdminPageProvider(): array
    {
        return [
            'popup ads' => ['/admin/popup-ads'],
            'popup create' => ['/admin/popup-ads/create'],
            'shop pages' => ['/admin/shop-pages'],
            'shop pages create' => ['/admin/shop-pages/create'],
            'sales analytics' => ['/admin/sales-analytics'],
            'shipping create' => ['/admin/shipping-zones/create'],
            'marketing contact create' => ['/admin/marketing/marketing-contacts/create'],
            'marketing campaign create' => ['/admin/marketing/marketing-campaigns/create'],
            'coupon create' => ['/admin/coupons/create'],
            'mobile push' => ['/admin/send-mobile-push'],
        ];
    }

    #[DataProvider('superAdminPageProvider')]
    public function test_super_admin_can_load_admin_pages(string $path): void
    {
        $response = $this->actingAs($this->adminUser())->followingRedirects()->get($path);

        $response->assertSuccessful();
        $response->assertDontSee('Internal Server Error', false);
        $response->assertDontSee('SQLSTATE', false);
    }

    public function test_guest_cannot_access_parrot_dashboard(): void
    {
        $this->get('/admin')->assertRedirect();
    }

    public function test_orders_cannot_be_created_from_admin(): void
    {
        $this->actingAs($this->adminUser());

        $this->assertFalse(OrderResource::canCreate());
        $this->get('/admin/orders/create')->assertNotFound();
    }

    public function test_super_admin_can_crud_popup_ad(): void
    {
        Storage::fake('public');
        $this->actingAs($this->adminUser());

        $image = UploadedFile::fake()->image('popup-crud.jpg', 900, 600);

        Livewire::test(CreatePopupAd::class)
            ->set('data.title', 'CRUD popup')
            ->set('data.cta_label', 'Grab deal')
            ->set('data.cta_url', '/products?on_sale=1')
            ->set('data.is_active', true)
            ->set('data.image_path', [$image])
            ->call('create')
            ->assertHasNoFormErrors();

        $popup = ShopPopupAd::query()->where('title', 'CRUD popup')->first();
        $this->assertNotNull($popup);

        Livewire::test(EditPopupAd::class, ['record' => $popup->getRouteKey()])
            ->set('data.title', 'CRUD popup updated')
            ->call('save')
            ->assertHasNoFormErrors();

        $popup->refresh();
        $this->assertSame('CRUD popup updated', $popup->title);

        Livewire::test(EditPopupAd::class, ['record' => $popup->getRouteKey()])
            ->callAction('delete');

        $this->assertNull(ShopPopupAd::query()->find($popup->id));
    }

    public function test_super_admin_can_crud_shop_page(): void
    {
        $this->actingAs($this->adminUser());
        $slug = 'crud-page-'.now()->format('His');

        Livewire::test(CreateShopPage::class)
            ->set('data.title', 'CRUD Page')
            ->set('data.slug', $slug)
            ->set('data.is_published', true)
            ->set('data.body', '<p>Smoke test content</p>')
            ->call('create')
            ->assertHasNoFormErrors();

        $page = ShopPage::query()->where('slug', $slug)->first();
        $this->assertNotNull($page);

        Livewire::test(EditShopPage::class, ['record' => $page->getRouteKey()])
            ->set('data.title', 'CRUD Page Updated')
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame('CRUD Page Updated', $page->title);

        Livewire::test(EditShopPage::class, ['record' => $page->getRouteKey()])
            ->callAction('delete');

        $this->assertNull(ShopPage::query()->find($page->id));
    }

    public function test_super_admin_can_crud_shipping_zone(): void
    {
        $this->actingAs($this->adminUser());

        Livewire::test(CreateShippingZone::class)
            ->set('data.name', 'CRUD Zone')
            ->set('data.province', 'Gandaki')
            ->set('data.district', 'Pokhara')
            ->set('data.rate', 175)
            ->call('create')
            ->assertHasNoFormErrors();

        $zone = ShippingZone::query()->where('name', 'CRUD Zone')->first();
        $this->assertNotNull($zone);

        Livewire::test(EditShippingZone::class, ['record' => $zone->getRouteKey()])
            ->set('data.rate', 199)
            ->call('save')
            ->assertHasNoFormErrors();

        $zone->refresh();
        $this->assertSame(199, (int) $zone->rate);

        Livewire::test(EditShippingZone::class, ['record' => $zone->getRouteKey()])
            ->callAction('delete');

        $this->assertNull(ShippingZone::query()->find($zone->id));
    }

    public function test_super_admin_can_crud_marketing_contact(): void
    {
        $this->actingAs($this->adminUser());
        $email = 'crud-'.now()->format('His').'@example.com';

        Livewire::test(CreateMarketingContact::class)
            ->set('data.email', $email)
            ->set('data.name', 'CRUD Contact')
            ->set('data.subscribed', true)
            ->call('create')
            ->assertHasNoFormErrors();

        $contact = MarketingContact::query()->where('email', $email)->first();
        $this->assertNotNull($contact);

        Livewire::test(EditMarketingContact::class, ['record' => $contact->getRouteKey()])
            ->set('data.name', 'CRUD Contact Updated')
            ->call('save')
            ->assertHasNoFormErrors();

        $contact->refresh();
        $this->assertSame('CRUD Contact Updated', $contact->name);

        $contactId = $contact->id;
        $contact->delete();
        $this->assertNull(MarketingContact::query()->find($contactId));
    }

    public function test_super_admin_can_crud_marketing_campaign(): void
    {
        $this->actingAs($this->adminUser());
        $subject = 'CRUD Campaign '.now()->format('His');

        Livewire::test(CreateMarketingCampaign::class)
            ->set('data.subject', $subject)
            ->set('data.body_html', '<p>Hello gamers</p>')
            ->call('create')
            ->assertHasNoFormErrors();

        $campaign = MarketingCampaign::query()->where('subject', $subject)->first();
        $this->assertNotNull($campaign);

        Livewire::test(EditMarketingCampaign::class, ['record' => $campaign->getRouteKey()])
            ->set('data.subject', $subject.' Updated')
            ->call('save')
            ->assertHasNoFormErrors();

        $campaign->refresh();
        $this->assertSame($subject.' Updated', $campaign->subject);

        $campaignId = $campaign->id;
        $campaign->delete();
        $this->assertNull(MarketingCampaign::query()->find($campaignId));
    }

    public function test_super_admin_can_edit_shop_settings(): void
    {
        $this->actingAs($this->adminUser());
        $shop = $this->defaultShop();

        Livewire::test(EditShop::class, ['record' => $shop->getRouteKey()])
            ->set('data.tagline', 'Updated tagline from CRUD test')
            ->call('save')
            ->assertHasNoFormErrors();

        $shop->refresh();
        $this->assertSame('Updated tagline from CRUD test', $shop->tagline);
    }

    public function test_super_admin_can_open_create_user_page(): void
    {
        $this->actingAs($this->adminUser())
            ->get('/admin/users/create')
            ->assertSuccessful();
    }

    public function test_super_admin_can_crud_team_user(): void
    {
        $this->actingAs($this->adminUser());
        $email = 'staff-'.now()->format('His').'@nepalshop.test';

        Livewire::test(CreateUser::class)
            ->set('data.name', 'Staff Merchant')
            ->set('data.email', $email)
            ->set('data.password', 'StaffPass1!')
            ->set('data.password_confirmation', 'StaffPass1!')
            ->set('data.panel_roles', ['merchant'])
            ->set('data.email_verified', true)
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', $email)->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('merchant'));
        $this->assertTrue($user->belongsToShop($this->defaultShop()->id));

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->set('data.name', 'Staff Merchant Updated')
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();
        $this->assertSame('Staff Merchant Updated', $user->name);

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->callAction('delete');

        $this->assertNull(User::query()->find($user->id));
    }

    public function test_sales_analytics_page_loads_for_super_admin(): void
    {
        $this->actingAs($this->adminUser());

        Livewire::test(SalesAnalytics::class)
            ->assertSuccessful();
    }

    public function test_super_admin_can_crud_coupon(): void
    {
        $this->actingAs($this->adminUser());
        $code = 'CRUD'.now()->format('His');

        Livewire::test(CreateCoupon::class)
            ->set('data.code', $code)
            ->set('data.type', CouponType::Percentage->value)
            ->set('data.value', 10)
            ->set('data.min_order_amount', 500)
            ->set('data.max_uses', 100)
            ->set('data.is_active', true)
            ->call('create')
            ->assertHasNoFormErrors();

        $coupon = Coupon::query()->where('code', mb_strtoupper($code))->first();
        $this->assertNotNull($coupon);
        $this->assertSame(CouponType::Percentage, $coupon->type);

        Livewire::test(EditCoupon::class, ['record' => $coupon->getRouteKey()])
            ->set('data.value', 15)
            ->call('save')
            ->assertHasNoFormErrors();

        $coupon->refresh();
        $this->assertSame('15.00', $coupon->value);

        Livewire::test(EditCoupon::class, ['record' => $coupon->getRouteKey()])
            ->callAction('delete');

        $this->assertNull(Coupon::query()->find($coupon->id));
    }

    public function test_send_mobile_push_page_queues_job(): void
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
                && $job->body === 'New deals are live in the app.'
                && $job->data['type'] === 'promo'
                && $job->data['target'] === 'on_sale';
        });
    }

    public function test_marketing_user_cannot_create_products_or_manage_users(): void
    {
        $shop = $this->defaultShop();
        $marketing = $this->marketingUserForShop($shop);

        app(ShopContext::class)->set($shop);
        $this->actingAs($marketing);

        $this->assertFalse(ProductResource::canCreate());
        $this->assertFalse(UserResource::canViewAny());
        $this->get('/admin/products/create')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
    }

    public function test_marketing_user_can_access_marketing_resources(): void
    {
        $shop = $this->defaultShop();
        $marketing = $this->marketingUserForShop($shop);

        app(ShopContext::class)->set($shop);
        $this->actingAs($marketing);

        $this->assertTrue(MarketingContactResource::canViewAny());
        $this->assertTrue(MarketingCampaignResource::canViewAny());
        $this->get('/admin/marketing/marketing-contacts')->assertSuccessful();
        $this->get('/admin/marketing/marketing-campaigns')->assertSuccessful();
        $this->get('/admin/send-mobile-push')->assertSuccessful();
    }

    public function test_merchant_cannot_view_foreign_shop_order_in_admin(): void
    {
        $shopA = $this->defaultShop();
        $shopB = Shop::create([
            'slug' => 'foreign-shop',
            'name' => 'Foreign Shop',
            'shipping_flat_rate' => 100,
        ]);

        $merchant = $this->merchantUserForShop($shopA);
        app(ShopContext::class)->set($shopA);
        $this->actingAs($merchant);

        $foreignOrder = Order::create([
            'shop_id' => $shopB->id,
            'order_number' => 'ORD-CRUD-FOREIGN',
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Pending,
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

    protected function marketingUserForShop(Shop $shop): User
    {
        Permission::firstOrCreate(['name' => 'ViewAny:MarketingContact', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'ViewAny:MarketingCampaign', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'ViewAny:Order', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'View:Order', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'View:SendMobilePush', 'guard_name' => 'web']);

        $role = Role::firstOrCreate(['name' => 'marketing', 'guard_name' => 'web']);
        $role->syncPermissions([
            'ViewAny:MarketingContact',
            'ViewAny:MarketingCampaign',
            'ViewAny:Order',
            'View:Order',
            'View:SendMobilePush',
        ]);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('marketing');
        $user->shops()->attach($shop->id, ['role' => 'marketing']);

        return $user;
    }

    protected function merchantUserForShop(Shop $shop): User
    {
        foreach (['ViewAny:Order', 'View:Order', 'ViewAny:Product', 'View:Product'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'merchant', 'guard_name' => 'web']);
        $role->syncPermissions(['ViewAny:Order', 'View:Order', 'ViewAny:Product', 'View:Product']);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('merchant');
        $user->shops()->attach($shop->id, ['role' => 'merchant']);

        return $user;
    }
}
