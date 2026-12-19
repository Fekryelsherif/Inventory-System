<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Create or update the administrator from environment variables.
     *
     * Set ADMIN_EMAIL and ADMIN_PASSWORD before running this seeder.
     * No default administrator password is stored in the codebase.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'fname' => env('ADMIN_FIRST_NAME', 'Admin'),
                'lname' => env('ADMIN_LAST_NAME', 'System'),
                'phone' => env('ADMIN_PHONE', '01000000000'),
                'address' => env('ADMIN_ADDRESS'),
                'profile_image' => null,
                'password' => Hash::make($password),
                'role' => 'admin',
            ]
        );
    }
}
