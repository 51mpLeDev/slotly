<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Events\BookingCreated;
use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(private readonly AvailabilityService $availability)
    {
    }

    public function book(Schedule $schedule, User $client, string $date, string $startTime): Booking
    {
        if (! $client->isClient()) {
            throw ValidationException::withMessages([
                'client' => ['Записываться могут только клиенты.'],
            ]);
        }

        if (! $schedule->is_active) {
            throw new SlotUnavailableException('Запись по этой ссылке сейчас недоступна.');
        }

        $booking = $this->transactionWithRetry(function () use ($schedule, $client, $date, $startTime) {
            $locked = Schedule::query()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            $locked->load('workingDays');

            $slot = $this->availability->findSlot($locked, $date, $startTime);

            if ($slot === null || ! $slot['available']) {
                throw new SlotUnavailableException(
                    $slot !== null && (int) $slot['remaining'] === 0
                        ? 'На это время мест нет.'
                        : 'Выбранный слот недоступен для записи.'
                );
            }

            $alreadyBooked = Booking::query()
                ->where('schedule_id', $locked->id)
                ->where('client_id', $client->id)
                ->whereDate('booking_date', $date)
                ->where('start_time', $this->availability->normalizeTime($startTime))
                ->where('status', BookingStatus::Confirmed)
                ->lockForUpdate()
                ->exists();

            if ($alreadyBooked) {
                throw new SlotUnavailableException('Вы уже записаны на это время.');
            }

            $confirmedCount = Booking::query()
                ->where('schedule_id', $locked->id)
                ->whereDate('booking_date', $date)
                ->where('start_time', $this->availability->normalizeTime($startTime))
                ->where('status', BookingStatus::Confirmed)
                ->lockForUpdate()
                ->count();

            if ($confirmedCount >= $locked->capacity()) {
                throw new SlotUnavailableException('На это время мест нет.');
            }

            $booking = Booking::query()->create([
                'schedule_id' => $locked->id,
                'admin_id' => $locked->admin_id,
                'client_id' => $client->id,
                'booking_date' => $date,
                'start_time' => $this->availability->normalizeTime($startTime),
                'end_time' => $this->availability->normalizeTime($slot['end_time']),
                'status' => BookingStatus::Confirmed,
            ]);

            $this->reserveSeat($locked, $booking, $date, $startTime);

            return $booking;
        });

        $booking->load(['client', 'admin', 'schedule']);

        BookingCreated::dispatch($booking);

        return $booking->fresh(['client', 'admin', 'schedule']);
    }

    public function cancel(Booking $booking, User $client): Booking
    {
        if ($booking->client_id !== $client->id) {
            abort(403, 'Нельзя отменить чужую запись.');
        }

        if (! $booking->isConfirmed()) {
            throw ValidationException::withMessages([
                'booking' => ['Эта запись уже отменена.'],
            ]);
        }

        $timezone = $booking->schedule?->timezone ?: config('slotly.default_timezone');
        $startsAt = Carbon::parse(
            $booking->booking_date->toDateString().' '.$this->availability->normalizeTime((string) $booking->start_time),
            $timezone
        );

        if ($startsAt->lte(Carbon::now($timezone))) {
            throw ValidationException::withMessages([
                'booking' => ['Нельзя отменить прошедшую запись.'],
            ]);
        }

        return $this->transactionWithRetry(function () use ($booking) {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== BookingStatus::Confirmed) {
                throw ValidationException::withMessages([
                    'booking' => ['Эта запись уже отменена.'],
                ]);
            }

            $locked->update(['status' => BookingStatus::Cancelled]);
            BookingSeat::query()->where('booking_id', $locked->id)->delete();

            return $locked->fresh(['client', 'admin', 'schedule']);
        });
    }

    /**
     * @template T
     * @param  callable(): T  $callback
     * @return T
     */
    private function transactionWithRetry(callable $callback): mixed
    {
        $attempts = 0;

        while (true) {
            try {
                return DB::transaction($callback);
            } catch (QueryException $exception) {
                $attempts++;
                if ($attempts >= 8 || ! $this->isLockedDatabase($exception)) {
                    throw $exception;
                }
                usleep(25_000 * $attempts);
            }
        }
    }

    private function isLockedDatabase(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'database is locked')
            || str_contains($message, 'database is busy');
    }

    private function reserveSeat(Schedule $schedule, Booking $booking, string $date, string $startTime): void
    {
        $attempts = $schedule->capacity();

        for ($attempt = 0; $attempt < $attempts; $attempt++) {
            $seatNumber = $this->nextFreeSeat($schedule, $date, $startTime);

            try {
                BookingSeat::query()->create([
                    'booking_id' => $booking->id,
                    'schedule_id' => $schedule->id,
                    'booking_date' => $date,
                    'start_time' => $this->availability->normalizeTime($startTime),
                    'seat_number' => $seatNumber,
                ]);

                return;
            } catch (QueryException $exception) {
                if ($this->isLockedDatabase($exception)) {
                    throw $exception;
                }
                // Another transaction took this seat. Retry with the next free number.
            }
        }

        throw new SlotUnavailableException('На это время мест нет.');
    }

    private function nextFreeSeat(Schedule $schedule, string $date, string $startTime): int
    {
        $used = BookingSeat::query()
            ->where('schedule_id', $schedule->id)
            ->whereDate('booking_date', $date)
            ->where('start_time', $this->availability->normalizeTime($startTime))
            ->lockForUpdate()
            ->pluck('seat_number')
            ->all();

        for ($seat = 1; $seat <= $schedule->capacity(); $seat++) {
            if (! in_array($seat, $used, true)) {
                return $seat;
            }
        }

        throw new SlotUnavailableException('На это время мест нет.');
    }
}
