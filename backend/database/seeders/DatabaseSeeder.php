<?php

namespace Database\Seeders;

use App\Enums\BookingType;
use App\Enums\UserRole;
use App\Models\Schedule;
use App\Models\User;
use App\Models\WorkingDay;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->create([
            'first_name' => 'Алина',
            'last_name' => 'Каримова',
            'phone' => '+79000000001',
            'business_name' => 'Студия Slotly',
            'role' => UserRole::Admin,
            'phone_verified_at' => now(),
        ]);

        $schedule = Schedule::query()->create([
            'admin_id' => $admin->id,
            'public_slug' => 'demo-studio',
            'booking_type' => BookingType::Group,
            'max_participants' => 3,
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'timezone' => 'Asia/Dushanbe',
            'is_active' => true,
        ]);

        foreach ([1, 2, 3, 4, 5] as $day) {
            WorkingDay::query()->create([
                'schedule_id' => $schedule->id,
                'day_of_week' => $day,
            ]);
        }

        User::query()->create([
            'first_name' => 'Иван',
            'last_name' => 'Петров',
            'phone' => '+79000000011',
            'role' => UserRole::Client,
            'phone_verified_at' => now(),
        ]);
    }
}
