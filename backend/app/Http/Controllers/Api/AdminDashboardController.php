<?php

namespace App\Http\Controllers\Api;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Http\Resources\ScheduleResource;
use App\Services\AvailabilityService;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function __construct(private readonly AvailabilityService $availability)
    {
    }

    public function show(Request $request): JsonResponse
    {
        $admin = $request->user();
        $schedule = $admin->schedule()->with(['workingDays', 'admin'])->first();

        $bookingsQuery = $admin->adminBookings();
        $confirmedCount = (clone $bookingsQuery)->where('status', BookingStatus::Confirmed)->count();

        $upcoming = collect();
        $freeSeats = 0;

        if ($schedule !== null) {
            $timezone = $schedule->timezone ?: config('slotly.default_timezone');
            $now = Carbon::now($timezone);

            $upcoming = $admin->adminBookings()
                ->with(['client', 'admin', 'schedule'])
                ->where('status', BookingStatus::Confirmed)
                ->orderBy('booking_date')
                ->orderBy('start_time')
                ->get()
                ->filter(function ($booking) use ($timezone, $now) {
                    $startsAt = Carbon::parse(
                        $booking->booking_date->toDateString().' '.substr((string) $booking->start_time, 0, 8),
                        $timezone
                    );

                    return $startsAt->gte($now);
                })
                ->take(8)
                ->values();

            $freeSeats = $this->availability->remainingSeats($schedule);
        }

        return ApiResponse::success([
            'bookings_count' => $confirmedCount,
            'free_seats' => $freeSeats,
            'upcoming_bookings' => BookingResource::collection($upcoming),
            'schedule' => $schedule ? new ScheduleResource($schedule) : null,
            'public_url' => $schedule
                ? rtrim((string) config('slotly.frontend_url'), '/').'/booking/'.$schedule->public_slug
                : null,
        ]);
    }
}
