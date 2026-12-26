<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingSeat extends Model
{
    protected $fillable = [
        'booking_id',
        'schedule_id',
        'booking_date',
        'start_time',
        'seat_number',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'seat_number' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
