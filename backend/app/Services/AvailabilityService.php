<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Schedule;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class AvailabilityService
{
    public function horizon(Schedule $schedule): array
    {
        $timezone = $schedule->timezone ?: config('slotly.default_timezone');
        $now = Carbon::now($timezone);
        $from = $now->copy()->startOfDay();
        $to = $from->copy()->addDays((int) config('slotly.availability_days') - 1);

        return [$from, $to, $now];
    }

    /**
     * @return list<array{date: string, slots: list<array<string, mixed>>}>
     */
    public function availableDates(Schedule $schedule): array
    {
        [$from, $to] = $this->horizon($schedule);
        $days = [];

        for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
            $slots = $this->slotsForDate($schedule, $date->toDateString(), onlyAvailable: true);
            if ($slots !== []) {
                $days[] = [
                    'date' => $date->toDateString(),
                    'slots' => $slots,
                ];
            }
        }

        return $days;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function slotsForDate(Schedule $schedule, string $date, bool $onlyAvailable = true): array
    {
        $schedule->loadMissing('workingDays');
        $timezone = $schedule->timezone ?: config('slotly.default_timezone');
        $day = Carbon::parse($date, $timezone)->startOfDay();

        if (! $this->isWorkingDay($schedule, $day)) {
            return [];
        }

        $duration = (int) config('slotly.slot_duration_minutes');
        $start = $this->combine($day, (string) $schedule->start_time, $timezone);
        $end = $this->combine($day, (string) $schedule->end_time, $timezone);
        $now = Carbon::now($timezone);
        $capacity = $schedule->capacity();
        $occupied = $this->confirmedCounts($schedule, $day->toDateString());

        $slots = [];

        for ($slotStart = $start->copy(); $slotStart->copy()->addMinutes($duration)->lte($end); $slotStart->addMinutes($duration)) {
            $slotEnd = $slotStart->copy()->addMinutes($duration);
            $startKey = $slotStart->format('H:i:s');
            $taken = (int) ($occupied[$this->timeKey($startKey)] ?? 0);
            $remaining = max(0, $capacity - $taken);
            $isPast = $slotStart->lte($now);
            $available = ! $isPast && $remaining > 0;

            if ($onlyAvailable && ! $available) {
                continue;
            }

            $slots[] = [
                'date' => $day->toDateString(),
                'start_time' => $slotStart->format('H:i'),
                'end_time' => $slotEnd->format('H:i'),
                'capacity' => $capacity,
                'booked' => $taken,
                'remaining' => $remaining,
                'available' => $available,
            ];
        }

        return $slots;
    }

    public function findSlot(Schedule $schedule, string $date, string $startTime): ?array
    {
        $normalized = $this->normalizeTime($startTime);

        foreach ($this->slotsForDate($schedule, $date, onlyAvailable: false) as $slot) {
            if ($this->normalizeTime($slot['start_time']) === $normalized) {
                return $slot;
            }
        }

        return null;
    }

    public function remainingSeats(Schedule $schedule): int
    {
        $total = 0;

        foreach ($this->availableDates($schedule) as $day) {
            foreach ($day['slots'] as $slot) {
                $total += (int) $slot['remaining'];
            }
        }

        return $total;
    }

    public function slotFitsSchedule(Schedule $schedule, string $date, string $startTime): bool
    {
        return $this->findSlot($schedule, $date, $startTime) !== null;
    }

    private function isWorkingDay(Schedule $schedule, CarbonInterface $day): bool
    {
        $isoDay = (int) $day->isoWeekday();

        return $schedule->workingDays->contains(
            fn ($workingDay) => (int) $workingDay->day_of_week === $isoDay
        );
    }

    /**
     * @return array<string, int>
     */
    private function confirmedCounts(Schedule $schedule, string $date): array
    {
        return Booking::query()
            ->where('schedule_id', $schedule->id)
            ->whereDate('booking_date', $date)
            ->where('status', BookingStatus::Confirmed)
            ->selectRaw('start_time, COUNT(*) as aggregate')
            ->groupBy('start_time')
            ->pluck('aggregate', 'start_time')
            ->mapWithKeys(fn ($count, $time) => [$this->timeKey((string) $time) => (int) $count])
            ->all();
    }

    private function combine(CarbonInterface $day, string $time, string $timezone): Carbon
    {
        return Carbon::parse($day->toDateString().' '.$this->normalizeTime($time), $timezone);
    }

    public function normalizeTime(string $time): string
    {
        $time = trim($time);

        if (preg_match('/^\d{2}:\d{2}$/', $time)) {
            return $time.':00';
        }

        return Carbon::parse($time)->format('H:i:s');
    }

    private function timeKey(string $time): string
    {
        return substr($this->normalizeTime($time), 0, 8);
    }

    /**
     * Future confirmed bookings that would fall outside the proposed schedule.
     *
     * @param  Collection<int, int>  $workingDays
     */
    public function conflictingFutureBookings(Schedule $schedule, array $workingDays, string $startTime, string $endTime, int $capacity): Collection
    {
        $timezone = $schedule->timezone ?: config('slotly.default_timezone');
        $now = Carbon::now($timezone);

        return $schedule->bookings()
            ->where('status', BookingStatus::Confirmed)
            ->get()
            ->filter(function (Booking $booking) use ($workingDays, $startTime, $endTime, $timezone, $now, $schedule, $capacity) {
                $start = Carbon::parse($booking->booking_date->toDateString().' '.$this->normalizeTime((string) $booking->start_time), $timezone);
                if ($start->lt($now)) {
                    return false;
                }

                $isoDay = (int) $start->isoWeekday();
                if (! in_array($isoDay, $workingDays, true)) {
                    return true;
                }

                $slotStart = $this->normalizeTime((string) $booking->start_time);
                $slotEnd = $this->normalizeTime((string) $booking->end_time);
                if ($slotStart < $this->normalizeTime($startTime) || $slotEnd > $this->normalizeTime($endTime)) {
                    return true;
                }

                $taken = Booking::query()
                    ->where('schedule_id', $schedule->id)
                    ->whereDate('booking_date', $booking->booking_date)
                    ->where('start_time', $booking->start_time)
                    ->where('status', BookingStatus::Confirmed)
                    ->count();

                return $taken > $capacity;
            })
            ->values();
    }
}
