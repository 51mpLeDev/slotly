<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScheduleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $frontend = rtrim((string) config('slotly.frontend_url'), '/');

        return [
            'id' => $this->id,
            'public_slug' => $this->public_slug,
            'public_url' => $frontend.'/booking/'.$this->public_slug,
            'booking_type' => $this->booking_type->value,
            'max_participants' => $this->capacity(),
            'start_time' => substr((string) $this->start_time, 0, 5),
            'end_time' => substr((string) $this->end_time, 0, 5),
            'timezone' => $this->timezone,
            'is_active' => $this->is_active,
            'working_days' => $this->workingDays->pluck('day_of_week')->sort()->values(),
            'admin' => $this->whenLoaded('admin', fn () => [
                'id' => $this->admin->id,
                'first_name' => $this->admin->first_name,
                'last_name' => $this->admin->last_name,
                'full_name' => $this->admin->fullName(),
                'business_name' => $this->admin->business_name,
            ]),
        ];
    }
}
