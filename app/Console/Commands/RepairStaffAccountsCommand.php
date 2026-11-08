<?php

namespace App\Console\Commands;

use App\Models\Shop;
use App\Models\User;
use Database\Seeders\ShieldRolesSeeder;
use Illuminate\Console\Command;

class RepairStaffAccountsCommand extends Command
{
    protected $signature = 'admin:repair-staff {--email=admin@nepalshop.test : Staff email to repair}';

    protected $description = 'Ensure a staff account can access /admin (verified email, shop link, super_admin role)';

    public function handle(): int
    {
        $email = (string) $this->option('email');
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->components->error("No user found for [{$email}].");

            return self::FAILURE;
        }

        $shop = Shop::query()->where('slug', 'default')->first();

        if ($shop === null) {
            $this->components->error('Default shop not found. Run php artisan db:seed first.');

            return self::FAILURE;
        }

        $user->forceFill([
            'is_admin' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $user->shops()->syncWithoutDetaching([$shop->id => ['role' => 'super_admin']]);

        $seeder = app(ShieldRolesSeeder::class);
        $seeder->setCommand($this);
        $seeder->run();

        $user->assignRole('super_admin');

        $this->components->info("Repaired staff account [{$email}].");
        $this->line('  Panel URL: /admin/users/create');
        $this->line('  Clear caches if routes still fail: php artisan route:clear');

        return self::SUCCESS;
    }
}
