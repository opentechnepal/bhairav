<?php

namespace Tests\Feature;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\HeroSlides\Pages\CreateHeroSlide;
use App\Filament\Resources\HeroSlides\Pages\EditHeroSlide;
use App\Filament\Resources\HeroSlides\Pages\ListHeroSlides;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShopHeroSlide;
use App\Models\User;
use App\Support\OrderCancellationReasons;
use App\Support\ShopContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesVerifiedUsers;
use Tests\Concerns\SeedsDefaultShop;
use Tests\Concerns\SetsUpAdminPanel;
use Tests\TestCase;

class AdminPanelSmokeTest extends TestCase
{
    use CreatesVerifiedUsers, RefreshDatabase, SeedsDefaultShop, SetsUpAdminPanel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpAdminPanel();
    }

    protected function admin(): User
    {
        return $this->adminUser();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function adminPageProvider(): array
    {
        return [
            'dashboard' => ['/admin'],
            'products index' => ['/admin/products'],
            'products create' => ['/admin/products/create'],
            'categories index' => ['/admin/categories'],
            'categories create' => ['/admin/categories/create'],
            'orders index' => ['/admin/orders'],
            'hero slides' => ['/admin/hero-slides'],
            'shipping zones' => ['/admin/shipping-zones'],
            'marketing contacts' => ['/admin/marketing/marketing-contacts'],
            'marketing campaigns' => ['/admin/marketing/marketing-campaigns'],
            'users' => ['/admin/users'],
            'shops' => ['/admin/shops'],
            'popup ads' => ['/admin/popup-ads'],
            'shop pages' => ['/admin/shop-pages'],
            'sales analytics' => ['/admin/sales-analytics'],
        ];
    }

    #[DataProvider('adminPageProvider')]
    public function test_admin_pages_load(string $path): void
    {
        $response = $this->actingAs($this->admin())->followingRedirects()->get($path);

        $response->assertSuccessful();
        $response->assertDontSee('Internal Server Error', false);
        $response->assertDontSee('Whoops', false);
        $response->assertDontSee('SQLSTATE', false);
    }

    public function test_admin_can_create_update_and_delete_product(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $slug = 'admin-smoke-'.now()->format('His');

        Livewire::test(ListProducts::class)
            ->assertSuccessful();

        Livewire::test(CreateProduct::class)
            ->set('data.name', 'Admin Smoke Product')
            ->set('data.slug', $slug)
            ->set('data.price', 999)
            ->set('data.stock_quantity', 5)
            ->set('data.is_active', true)
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::query()->where('slug', $slug)->first();
        $this->assertNotNull($product);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->set('data.name', 'Admin Smoke Product Updated')
            ->set('data.slug', $slug.'-v2')
            ->set('data.price', 1099)
            ->call('save')
            ->assertHasNoFormErrors();

        $product->refresh();
        $this->assertSame('Admin Smoke Product Updated', $product->name);
        $this->assertSame(1099, (int) $product->price);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->callAction('delete');

        $this->assertNull(Product::query()->where('slug', $slug)->first());
    }

    public function test_admin_can_create_update_and_delete_category(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $slug = 'admin-smoke-cat-'.now()->format('His');

        Livewire::test(ListCategories::class)
            ->assertSuccessful();

        Livewire::test(CreateCategory::class)
            ->set('data.name', 'Admin Smoke Category')
            ->set('data.slug', $slug)
            ->set('data.description', 'Temporary smoke-test category.')
            ->set('data.sort_order', 99)
            ->set('data.is_active', true)
            ->call('create')
            ->assertHasNoFormErrors();

        $category = Category::query()->where('slug', $slug)->first();
        $this->assertNotNull($category);

        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
            ->set('data.name', 'Admin Smoke Category Updated')
            ->set('data.slug', $slug.'-v2')
            ->call('save')
            ->assertHasNoFormErrors();

        $category->refresh();
        $this->assertSame('Admin Smoke Category Updated', $category->name);

        Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
            ->callAction('delete');

        $this->assertNull(Category::query()->where('slug', $slug)->first());
    }

    public function test_admin_can_view_and_edit_order(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $customer = $this->createVerifiedCustomer();

        $order = Order::query()->create([
            'shop_id' => app(ShopContext::class)->id(),
            'user_id' => $customer->id,
            'order_number' => 'SMOKE-ORD-'.now()->format('His'),
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Pending,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '9812345678',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Smoke test',
            'subtotal' => 500,
            'shipping_amount' => 80,
            'total' => 580,
            'payment_gateway' => 'cod',
        ]);

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertSuccessful();

        $tracking = 'SMOKE-'.now()->format('His');

        Livewire::test(EditOrder::class, ['record' => $order->getRouteKey()])
            ->set('data.tracking_number', $tracking)
            ->set('data.admin_notes', 'Updated during admin smoke test')
            ->call('save')
            ->assertHasNoFormErrors();

        $order->refresh();
        $this->assertSame($tracking, $order->tracking_number);
    }

    public function test_admin_can_create_update_and_delete_hero_slide(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        Storage::fake('public');

        $image = UploadedFile::fake()->image('hero-smoke.jpg', 800, 400);

        Livewire::test(ListHeroSlides::class)
            ->assertSuccessful();

        Livewire::test(CreateHeroSlide::class)
            ->set('data.title', 'Smoke hero slide')
            ->set('data.headline', 'Smoke test headline')
            ->set('data.cta_label', 'Shop now')
            ->set('data.is_active', true)
            ->set('data.image_path', [$image])
            ->call('create')
            ->assertHasNoFormErrors();

        $slide = ShopHeroSlide::query()
            ->where('headline', 'Smoke test headline')
            ->first();

        $this->assertNotNull($slide);

        Livewire::test(EditHeroSlide::class, ['record' => $slide->getRouteKey()])
            ->set('data.headline', 'Smoke test headline updated')
            ->call('save')
            ->assertHasNoFormErrors();

        $slide->refresh();
        $this->assertSame('Smoke test headline updated', $slide->headline);

        Livewire::test(EditHeroSlide::class, ['record' => $slide->getRouteKey()])
            ->callAction('delete');

        $this->assertNull(ShopHeroSlide::query()->find($slide->id));
    }

    public function test_api_customer_cancel_includes_reason_for_admin_history(): void
    {
        $customer = $this->createVerifiedCustomer();

        $shopId = app(ShopContext::class)->id();

        $order = Order::query()->create([
            'shop_id' => $shopId,
            'user_id' => $customer->id,
            'order_number' => 'SMOKE-CANCEL-'.now()->format('His'),
            'status' => OrderStatus::Pending,
            'payment_status' => OrderPaymentStatus::Pending,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '9812345678',
            'shipping_province' => 'Bagmati',
            'shipping_district' => 'Kathmandu',
            'shipping_street' => 'Smoke test street',
            'subtotal' => 100,
            'shipping_amount' => 50,
            'total' => 150,
            'payment_gateway' => 'cod',
        ]);

        $this->actingAsApiUser($customer);

        $response = $this->postJson('/api/v1/orders/'.$order->uuid.'/cancel', [
            'reason_code' => 'changed_mind',
            'reason_note' => 'Testing API cancellation flow',
        ]);

        $response->assertSuccessful()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('order_status_history', [
            'order_id' => $order->id,
            'status' => 'cancelled',
            'note' => OrderCancellationReasons::buildNote('changed_mind', 'Testing API cancellation flow'),
        ]);
    }
}
