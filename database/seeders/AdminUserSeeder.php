<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Provision the initial administrator account from environment configuration.
     *
     * Existing accounts are intentionally left untouched so this seeder cannot
     * reset credentials, identity, status, or account type.
     */
    public function run(): void
    {
        $email = config('admin.email');
        $password = config('admin.password');

        if (blank($email) || blank($password)) {
            $this->command?->warn('ADMIN_EMAIL and ADMIN_PASSWORD must be set; skipping administrator seeding.');

            return;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->command?->info('Administrator account already exists; leaving it unchanged.');

            return;
        }

        $user = new User;
        $user->forceFill([
            'name' => config('admin.name'),
            'email' => $email,
            'password' => $password,
            'is_admin' => true,
            'usertype' => 'Administrator',
            'is_active' => true,
            'email_verified_at' => now(),
        ])->save();
    }
}
