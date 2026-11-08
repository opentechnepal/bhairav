<?php

namespace Tests\Feature;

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
use Tests\Concerns\SeedsDefaultShop;
use Tests\TestCase;

class AdminDashboardStatsTest extends TestCase
{
    use RefreshDatabase, SeedsDefaultShop;

    public function test_dashboard_stats_link_to_resources_when_permitted(): void
    {
        $shop = Shop::where('slug', 'default')->first();
        app(ShopContext::class)->set($shop);

        Permission::create(['name' => 'ViewAny:Product', 'guard_name' => 'web']);
        Permission::create(['name' => 'ViewAny:Order', 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->givePermissionTo(['ViewAny:Product', 'ViewAny:Order']);
        $this->actingAs($user);

        $stats = $this->dashboardStats();

        $this->assertSame(ProductResource::getUrl('index'), $this->statUrl($stats[0]));
        $this->assertSame(
            ProductResource::getUrl('index', ['sort' => 'stock:asc']),
            $this->statUrl($stats[1]),
        );
        $this->assertSame(OrderResource::getUrl('index'), $this->statUrl($stats[2]));
        $this->assertStringContainsString('filters', $this->statUrl($stats[3]) ?? '');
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
