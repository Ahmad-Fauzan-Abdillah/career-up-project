<?php

namespace Database\Seeders;

use App\Console\Commands\EnsureAdminUser;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        EnsureAdminUser::syncFromConfig(true);
    }
}
