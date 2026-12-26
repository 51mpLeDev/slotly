<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreScheduleRequest;
use App\Http\Requests\Admin\UpdateScheduleRequest;
use App\Http\Resources\ScheduleResource;
use App\Services\ScheduleService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminScheduleController extends Controller
{
    public function __construct(private readonly ScheduleService $schedules)
    {
    }

    public function show(Request $request): JsonResponse
    {
        $schedule = $request->user()->schedule()->with(['workingDays', 'admin'])->first();

        return ApiResponse::success($schedule ? new ScheduleResource($schedule) : null);
    }

    public function store(StoreScheduleRequest $request): JsonResponse
    {
        $schedule = $this->schedules->create($request->user(), $request->validated());

        return ApiResponse::success(new ScheduleResource($schedule), 'Расписание сохранено.', 201);
    }

    public function update(UpdateScheduleRequest $request): JsonResponse
    {
        $schedule = $request->user()->schedule;

        if ($schedule === null) {
            return ApiResponse::error('Сначала создайте расписание.', 404);
        }

        $schedule = $this->schedules->update($schedule, $request->validated());

        return ApiResponse::success(new ScheduleResource($schedule), 'Расписание обновлено.');
    }
}
