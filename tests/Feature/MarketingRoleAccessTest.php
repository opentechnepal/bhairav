<?php

namespace Tests\Feature;

use App\Filament\Resources\Marketing\MarketingContactResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Widgets\ShopStatsOverview;
use App\Models\Shop;
use App\Models\User;
use App\Support\ShopContext;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class MarketingRoleAccessTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    protected function marketingUser(): User
    {
        $user = User::factory()->create();
        Role::create(['name' => 'marketing', 'guard_name' => 'web']);
        $user->assignRole('marketing');

        Permission::create(['name' => 'ViewAny:MarketingContact', 'guard_name' => 'web']);
        Permission::create(['name' => 'ViewAny:Order', 'guard_name' => 'web']);
        $user->givePermissionTo(['ViewAny:MarketingContact', 'ViewAny:Order']);

        return $user;
    }

    public function test_marketing_user_cannot_access_products(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        app(ShopContext::class)->set($shop);

        $user = $this->marketingUser();
        $this->actingAs($user);

        $this->assertTrue($user->can('ViewAny:MarketingContact'));
        $this->assertFalse($user->can('ViewAny:Product'));
        $this->assertFalse(ProductResource::canViewAny());
        $this->assertTrue(OrderResource::canViewAny());
        $this->assertTrue(MarketingContactResource::canViewAny());

        $stats = $this->dashboardStats();
        $this->assertCount(2, $stats);
        $this->assertNotNull($this->statUrl($stats[0]));
        $this->assertNotNull($this->statUrl($stats[1]));
        $this->assertStringContainsString('/admin/orders', (string) $this->statUrl($stats[0]));
    }

    /**
     * @return array<int, Stat>
     */
    private function dashboardStats(): array
    {
        $widget = new ShopStatsOverview;
        $method = new ReflectionMethod(ShopStatsOverview::class, 'getStats');
        $method->setAccessible(true);

        return $method->invoke($widget);
    }

    private function statUrl(Stat $stat): ?string
    {
        return $stat->getUrl();
    }
}
