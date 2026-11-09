<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\FcmNotificationService;
use Illuminate\Console\Command;

class FirebaseTestPushCommand extends Command
{
    protected $signature = 'firebase:test-push {email : User email with registered FCM device(s)}';

    protected $description = 'Send a test FCM notification to all devices registered for a user';

    public function handle(FcmNotificationService $fcm): int
    {
        if (! $fcm->isConfigured()) {
            $this->error('Firebase is not configured. Place the service account JSON at the path in FIREBASE_CREDENTIALS (see .env.example).');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No user found with that email.');

            return self::FAILURE;
        }

        $deviceCount = $user->devices()->count();

        if ($deviceCount === 0) {
            $this->error("User {$user->email} has no registered devices. Register via POST /api/v1/devices after login.");

            return self::FAILURE;
        }

        $fcm->sendToUser(
            $user,
            'Bhairav Pet Products test',
            'FCM is working.',
            ['type' => 'test'],
        );

        $this->info("Test push sent to {$deviceCount} device(s) for {$user->email}.");

        return self::SUCCESS;
    }
}
