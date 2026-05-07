<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Event;
use App\Models\Holiday;
use App\Models\Notice;
use App\Models\User;
use Illuminate\Database\Seeder;

class NoticeEventHolidaySeeder extends Seeder
{
    public function run(): void
    {
        $hrUser = User::query()->where('email', UserEmployeeSeeder::HR_EMAIL)->firstOrFail();
        $hrEmployee = Employee::query()->where('email', UserEmployeeSeeder::HR_EMAIL)->firstOrFail();

        Notice::query()->create([
            'title' => 'Welcome to the workplace portal',
            'content' => 'Use this portal for leave, documents, and company news. Contact HR if you need access help.',
            'date' => now()->toDateString(),
            'author' => trim($hrEmployee->first_name.' '.$hrEmployee->last_name),
            'author_id' => $hrUser->id,
            'audience' => [
                'type' => 'all',
                'targets' => [],
            ],
        ]);

        Notice::query()->create([
            'title' => 'Engineering team: sprint planning',
            'content' => 'Sprint planning is every Monday at 09:00 in the main conference room.',
            'date' => now()->addDay()->toDateString(),
            'author' => trim($hrEmployee->first_name.' '.$hrEmployee->last_name),
            'author_id' => $hrUser->id,
            'audience' => [
                'type' => 'department',
                'targets' => ['Engineering'],
            ],
        ]);

        Event::query()->create([
            'title' => 'Company town hall',
            'date' => now()->addWeeks(2)->format('Y-m-d'),
            'location' => 'Harare HQ — Hall A',
            'description' => 'Quarterly updates and Q&A with leadership.',
            'organizer' => 'HR',
            'created_by' => $hrUser->id,
        ]);

        Event::query()->create([
            'title' => 'Public holiday — office closed',
            'date' => '2026-04-18',
            'location' => null,
            'description' => 'National holiday; support on call only.',
            'organizer' => 'HR',
            'created_by' => $hrUser->id,
        ]);

        Holiday::query()->create([
            'name' => 'Independence Day',
            'date' => '2026-04-18',
            'description' => 'Public holiday',
        ]);

        Holiday::query()->create([
            'name' => 'Workers Day',
            'date' => '2026-05-01',
            'description' => 'Public holiday',
        ]);

        Holiday::query()->create([
            'name' => 'Africa Day',
            'date' => '2026-05-25',
            'description' => 'Public holiday',
        ]);
    }
}
