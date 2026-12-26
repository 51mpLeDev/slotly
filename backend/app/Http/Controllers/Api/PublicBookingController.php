<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\BookSlotRequest;
use App\Http\Resources\BookingResource;
use App\Models\Schedule;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class PublicBookingController extends Controller
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly BookingService $bookings,
    ) {
    }

    public function show(string $slug): JsonResponse
    {
        $schedule = $this->activeSchedule($slug);

        return ApiResponse::success([
            'business_name' => $schedule->admin->business_name,
            'admin_name' => $schedule->admin->fullName(),
            'booking_type' => $schedule->booking_type->value,
            'max_participants' => $schedule->capacity(),
            'timezone' => $schedule->timezone,
            'public_slug' => $schedule->public_slug,
        ]);
    }

    public function availability(string $slug): JsonResponse
    {
        $schedule = $this->activeSchedule($slug);

        return ApiResponse::success([
            'booking_type' => $schedule->booking_type->value,
            'max_participants' => $schedule->capacity(),
            'dates' => $this->availability->availableDates($schedule),
        ]);
    }

    public function book(BookSlotRequest $request, string $slug): JsonResponse
    {
        $schedule = $this->activeSchedule($slug);

        $booking = $this->bookings->book(
            $schedule,
            $request->user(),
            $request->validated('date'),
            $request->validated('start_time'),
        );

        return ApiResponse::success(
            new BookingResource($booking->load(['client', 'admin', 'schedule'])),
            'Вы успешно записаны.',
            201,
        );
    }

    private function activeSchedule(string $slug): Schedule
    {
        $schedule = Schedule::query()
            ->with(['admin', 'workingDays'])
            ->where('public_slug', $slug)
            ->where('is_active', true)
            ->first();

        if ($schedule === null) {
            abort(404, 'Страница записи не найдена.');
        }

        return $schedule;
    }
}
