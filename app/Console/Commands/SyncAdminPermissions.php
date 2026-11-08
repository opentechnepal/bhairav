<?php

namespace App\Console\Commands;

use Database\Seeders\ShieldRolesSeeder;
use Illuminate\Console\Command;

class SyncAdminPermissions extends Command
{
    protected $signature = 'admin:sync-permissions';

    protected $description = 'Regenerate Filament Shield permissions and sync super_admin, merchant, and marketing roles';

    public function handle(): int
    {
        $this->components->info('Regenerating admin permissions…');

        $seeder = app(ShieldRolesSeeder::class);
        $seeder->setCommand($this);
        $seeder->run();

        $this->components->info('Done. Clear caches if this is production:');
        $this->line('  php artisan config:cache');
        $this->line('  php artisan route:cache');
        $this->line('  php artisan view:cache');

        return self::SUCCESS;
    }
}
