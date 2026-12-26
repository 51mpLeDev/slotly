<?php

namespace App\Services;

use App\Enums\BookingType;
use App\Models\Schedule;
use App\Models\User;
use App\Models\WorkingDay;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ScheduleService
{
    public function __construct(private readonly AvailabilityService $availability)
    {
    }

    /**
     * @param  array{working_days: list<int>, start_time: string, end_time: string, booking_type: string, max_participants?: int|null, timezone?: string|null, is_active?: bool}  $data
     */
    public function create(User $admin, array $data): Schedule
    {
        if ($admin->schedule()->exists()) {
            throw ValidationException::withMessages([
                'schedule' => ['Расписание уже создано. Используйте обновление.'],
            ]);
        }

        return DB::transaction(function () use ($admin, $data) {
            $schedule = Schedule::query()->create([
                'admin_id' => $admin->id,
                'public_slug' => $this->uniqueSlug(),
                'booking_type' => $data['booking_type'],
                'max_participants' => $this->capacityFor($data),
                'start_time' => $this->availability->normalizeTime($data['start_time']),
                'end_time' => $this->availability->normalizeTime($data['end_time']),
                'timezone' => $data['timezone'] ?? config('slotly.default_timezone'),
                'is_active' => $data['is_active'] ?? true,
            ]);

            $this->syncWorkingDays($schedule, $data['working_days']);

            return $schedule->load(['workingDays', 'admin']);
        });
    }

    /**
     * @param  array{working_days: list<int>, start_time: string, end_time: string, booking_type: string, max_participants?: int|null, timezone?: string|null, is_active?: bool}  $data
     */
    public function update(Schedule $schedule, array $data): Schedule
    {
        $capacity = $this->capacityFor($data);
        $conflicts = $this->availability->conflictingFutureBookings(
            $schedule,
            array_map('intval', $data['working_days']),
            $data['start_time'],
            $data['end_time'],
            $capacity,
        );

        if ($conflicts->isNotEmpty()) {
            throw ValidationException::withMessages([
                'schedule' => ['Нельзя сохранить расписание: есть будущие записи, которые перестанут помещаться в новые настройки.'],
            ]);
        }

        return DB::transaction(function () use ($schedule, $data, $capacity) {
            $locked = Schedule::query()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'booking_type' => $data['booking_type'],
                'max_participants' => $capacity,
                'start_time' => $this->availability->normalizeTime($data['start_time']),
                'end_time' => $this->availability->normalizeTime($data['end_time']),
                'timezone' => $data['timezone'] ?? $locked->timezone,
                'is_active' => $data['is_active'] ?? $locked->is_active,
            ]);

            $this->syncWorkingDays($locked, $data['working_days']);

            return $locked->fresh(['workingDays', 'admin']);
        });
    }

    /**
     * @param  array{booking_type: string, max_participants?: int|null}  $data
     */
    private function capacityFor(array $data): int
    {
        if ($data['booking_type'] === BookingType::Group->value) {
            return (int) $data['max_participants'];
        }

        return 1;
    }

    /**
     * @param  list<int>  $days
     */
    private function syncWorkingDays(Schedule $schedule, array $days): void
    {
        $schedule->workingDays()->delete();

        foreach (array_unique(array_map('intval', $days)) as $day) {
            WorkingDay::query()->create([
                'schedule_id' => $schedule->id,
                'day_of_week' => $day,
            ]);
        }
    }

    private function uniqueSlug(): string
    {
        do {
            $slug = Str::lower(Str::random(12));
        } while (Schedule::query()->where('public_slug', $slug)->exists());

        return $slug;
    }
}
