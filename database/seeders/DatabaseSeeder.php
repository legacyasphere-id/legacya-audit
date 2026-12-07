<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = trim((string) env('AUDIT_ADMIN_EMAIL', ''));
        $adminPassword = (string) env('AUDIT_ADMIN_PASSWORD', '');

        if ($adminEmail !== '') {
            User::query()->updateOrCreate(
                ['email' => strtolower($adminEmail)],
                [
                    'name' => 'Legacya Studio Admin',
                    'password' => Hash::make($adminPassword !== '' ? $adminPassword : Str::random(24)),
                    'is_admin' => true,
                ],
            );
        }
    }
}
