<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientBookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $bookings = $request->user()
            ->clientBookings()
            ->with(['admin', 'client', 'schedule'])
            ->orderByDesc('booking_date')
            ->orderByDesc('start_time')
            ->get();

        return ApiResponse::success(BookingResource::collection($bookings));
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $booking = Booking::query()->with(['schedule', 'admin', 'client'])->find($id);

        if ($booking === null) {
            return ApiResponse::error('Запись не найдена.', 404);
        }

        $booking = $this->bookings->cancel($booking, $request->user());

        return ApiResponse::success(new BookingResource($booking), 'Запись отменена.');
    }
}
