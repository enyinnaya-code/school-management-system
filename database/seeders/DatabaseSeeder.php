<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * First super admin for a fresh install (user_type 1). Change the
     * password after the first login.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@stmarksacademy.test'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('StMarks@2026'),
                'user_type' => 1,
                'is_active' => 1,
            ]
        );
    }
}
