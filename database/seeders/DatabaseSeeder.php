<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Admin accounts are created with `php artisan app:create-admin`, not seeded,
     * so no password ever has to live in .env.
     */
    public function run(): void
    {
        //
    }
}
