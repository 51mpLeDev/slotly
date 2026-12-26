<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminBookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $bookings = $request->user()
            ->adminBookings()
            ->with(['client', 'admin', 'schedule'])
            ->orderByDesc('booking_date')
            ->orderByDesc('start_time')
            ->get();

        return ApiResponse::success(BookingResource::collection($bookings));
    }
}
