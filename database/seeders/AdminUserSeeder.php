<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'rohitjoshi2899@gmail.com');
        $password = env('ADMIN_PASSWORD', app()->isLocal() ? 'ChangeMe@2026!' : null);

        if (! $password) {
            $this->command?->warn('ADMIN_PASSWORD is not set — skipping admin user creation. Run `php artisan make:filament-user` instead.');

            return;
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Kumoun Aipan Admin',
                'password' => $password,
                'email_verified_at' => now(),
            ],
        );
    }
}
