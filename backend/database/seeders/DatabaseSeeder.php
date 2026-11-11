<?php

namespace Database\Seeders;

use App\Domain\Members\Models\Member;
use Illuminate\Database\Seeder;

/**
 * Root seeder, run on every container start.
 *
 * Demo data is only inserted into an empty database, so restarting the
 * application never duplicates records or disturbs saved decisions.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (Member::withTrashed()->exists()) {
            $this->command?->info('Existing data found, skipping demo data.');

            return;
        }

        $this->call(DemoDataSeeder::class);
    }
}
