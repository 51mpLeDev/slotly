<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_date' => $this->booking_date?->toDateString(),
            'start_time' => substr((string) $this->start_time, 0, 5),
            'end_time' => substr((string) $this->end_time, 0, 5),
            'status' => $this->status->value,
            'admin' => $this->whenLoaded('admin', fn () => [
                'id' => $this->admin->id,
                'full_name' => $this->admin->fullName(),
                'business_name' => $this->admin->business_name,
            ]),
            'client' => $this->whenLoaded('client', fn () => [
                'id' => $this->client->id,
                'full_name' => $this->client->fullName(),
                'first_name' => $this->client->first_name,
                'last_name' => $this->client->last_name,
                'phone' => $this->client->phone,
            ]),
            'schedule' => $this->whenLoaded('schedule', fn () => [
                'id' => $this->schedule->id,
                'public_slug' => $this->schedule->public_slug,
                'booking_type' => $this->schedule->booking_type->value,
                'timezone' => $this->schedule->timezone,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
