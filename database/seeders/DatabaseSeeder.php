<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Demo logins (password for all): see UserEmployeeSeeder::DEMO_PASSWORD
     * — hr@hunyani.api, alice@hunyani.api, bob@hunyani.api
     */
    public function run(): void
    {
        $this->call([
            UserEmployeeSeeder::class,
            NoticeEventHolidaySeeder::class,
            EmployeeRecordsSeeder::class,
            EngagementSeeder::class,
        ]);
    }
}
