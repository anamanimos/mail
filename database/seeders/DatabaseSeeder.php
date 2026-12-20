<?php

namespace Database\Seeders;

use App\Models\MailDomain;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminEmail = strtolower(trim((string) env('ADMIN_EMAIL', 'admin@tempmail.local')));
        $adminName = trim((string) env('ADMIN_NAME', 'Administrator'));
        $adminPassword = (string) env('ADMIN_PASSWORD', 'TempMailAdmin123!');

        User::query()->updateOrCreate(
            ['email' => $adminEmail],
            [
                'name' => $adminName,
                'password' => Hash::make($adminPassword),
                'role' => User::ROLE_ADMIN,
                'sso_provider' => null,
                'sso_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $defaultDomain = strtolower(trim((string) config('tempmail.mail_domain', 'example.com')));
        if ($defaultDomain !== '' && MailDomain::query()->count() === 0) {
            MailDomain::query()->create([
                'domain' => $defaultDomain,
                'is_active' => true,
                'is_default' => true,
                'notes' => 'Domain awal',
            ]);
        }
    }
}
