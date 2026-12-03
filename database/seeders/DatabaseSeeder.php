<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'demo@phptest.local'],
            ['name' => 'Demo User', 'password' => 'password'],
        );

        User::query()->updateOrCreate(
            ['email' => 'other@phptest.local'],
            ['name' => 'Other User', 'password' => 'password'],
        );
    }
}
