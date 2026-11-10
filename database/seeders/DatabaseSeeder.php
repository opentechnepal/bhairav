<?php

namespace Database\Seeders;

use App\Models\ShippingZone;
use App\Models\Shop;
use App\Models\ShopUser;
use App\Models\User;
use App\Services\DemoMediaInstaller;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $shop = Shop::updateOrCreate(
            ['slug' => 'default'],
            [
                // Bhairav Pet Products — brand assets live in public/images/.
                'name' => 'Bhairav Pet Products',
                'tagline' => 'Pet supplies, vet care, and boarding — Banepa, Kavre, Nepal',
                'meta_description' => 'Dog and cat food, toys and grooming supplies in Banepa, Kavre — plus vet care, boarding and training.',
                // Official palette sampled from the brand crest: crimson, charcoal, brass.
                'primary_color' => '#C8102E',
                'secondary_color' => '#1D1D1D',
                'accent_color' => '#B8862F',
                'font_family' => 'figtree',
                'theme_key' => 'default',
                'footer_text' => 'Pet care, supplies, and boarding for every companion. Serving Banepa, Kavre and the Kathmandu Valley.',
                // TODO(client): replace with the real shop address, phone number and social handles.
                'support_email' => 'care@bhairavpet.com.np',
                'support_phone' => '9801122334',
                'shipping_flat_rate' => 120,
                'esewa_enabled' => true,
                'khalti_enabled' => false,
                'imepay_enabled' => false,
                'cod_enabled' => true,
                'social_links' => [
                    // TODO(client): confirm official Facebook and Instagram pages.
                    'facebook' => 'https://facebook.com/bhairavpet',
                    'instagram' => 'https://instagram.com/bhairavpet',
                ],
            ],
        );

        $shippingZones = [
            ['name' => 'Kathmandu Valley', 'province' => 'Bagmati', 'district' => 'Kathmandu', 'rate' => 80],
            ['name' => 'Kathmandu Valley', 'province' => 'Bagmati', 'district' => 'Lalitpur', 'rate' => 80],
            ['name' => 'Kathmandu Valley', 'province' => 'Bagmati', 'district' => 'Bhaktapur', 'rate' => 80],
            ['name' => 'Bagmati Province', 'province' => 'Bagmati', 'district' => null, 'rate' => 150],
            ['name' => 'Outside Valley', 'province' => null, 'district' => null, 'rate' => 250],
        ];

        foreach ($shippingZones as $zone) {
            ShippingZone::firstOrCreate(
                [
                    'shop_id' => $shop->id,
                    'province' => $zone['province'],
                    'district' => $zone['district'],
                ],
                [
                    'name' => $zone['name'],
                    'rate' => $zone['rate'],
                ],
            );
        }

        // Demo passwords only — change every seeded account before production deploy.
        $admin = User::updateOrCreate(
            ['email' => 'admin@bhairav.test'],
            [
                'name' => 'Sunita Sharma',
                'phone' => '9801000001',
                'password' => Hash::make('password'),
            ],
        );
        $admin->forceFill([
            'is_admin' => true,
            'email_verified_at' => now(),
        ])->save();

        ShopUser::firstOrCreate(
            ['shop_id' => $shop->id, 'user_id' => $admin->id],
            ['role' => 'super_admin'],
        );

        $customer = User::updateOrCreate(
            ['email' => 'customer@bhairav.test'],
            [
                'name' => 'Ramesh Thapa',
                'phone' => '9812345678',
                'password' => Hash::make('password'),
            ],
        );
        $customer->forceFill([
            'is_admin' => false,
            'email_verified_at' => now(),
        ])->save();

        $marketingUser = User::updateOrCreate(
            ['email' => 'marketing@bhairav.test'],
            [
                'name' => 'Anita Gurung',
                'phone' => '9801000002',
                'password' => Hash::make('password'),
            ],
        );
        $marketingUser->forceFill([
            'is_admin' => false,
            'email_verified_at' => now(),
        ])->save();

        ShopUser::firstOrCreate(
            ['shop_id' => $shop->id, 'user_id' => $marketingUser->id],
            ['role' => 'marketing'],
        );

        $this->call(ShopCatalogSeeder::class, false, ['shop' => $shop, 'customer' => $customer]);

        app(DemoMediaInstaller::class)->installForShop($shop);

        $this->call(LegalPagesSeeder::class);

        $this->call(PetContentPagesSeeder::class);

        $this->call(ShieldRolesSeeder::class);
    }
}
