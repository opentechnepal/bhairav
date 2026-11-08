<?php

namespace App\Console\Commands;

use App\Models\Shop;
use App\Services\DemoMediaInstaller;
use App\Support\ShopResolver;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class InstallDemoMediaCommand extends Command
{
    protected $signature = 'shop:install-demo-media
                            {--shop= : Shop slug (defaults to SHOP_DEFAULT_SLUG / first active shop)}';

    protected $description = 'Download demo images (products, hero slides, popup ad) into storage';

    public function handle(DemoMediaInstaller $installer, ShopResolver $shopResolver): int
    {
        $shop = $this->resolveShop($shopResolver);

        if ($shop === null) {
            $this->components->error('No shop found. Run: php artisan migrate --seed');

            return self::FAILURE;
        }

        $this->components->info("Installing demo media for [{$shop->name}] (slug: {$shop->slug})…");

        $installer->installForShop($shop);

        $this->components->info('Done. Verify:');
        $this->line('  ls storage/app/public/popup-ads/');
        $this->line('  ls storage/app/public/hero-slides/');
        $this->line('  Homepage popup: open / in incognito (clear popup_ad_seen_* cookie if needed)');

        return self::SUCCESS;
    }

    private function resolveShop(ShopResolver $shopResolver): ?Shop
    {
        $slug = $this->option('shop');

        if (is_string($slug) && $slug !== '') {
            $shop = Shop::query()
                ->where('slug', $slug)
                ->where('is_active', true)
                ->first();

            if ($shop === null) {
                $this->components->warn("No active shop with slug [{$slug}].");

                return null;
            }

            return $shop;
        }

        try {
            return $shopResolver->resolveDefault();
        } catch (ModelNotFoundException) {
            return null;
        }
    }
}
