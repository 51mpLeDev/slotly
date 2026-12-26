<?php

namespace App\Models;

use App\Enums\BookingType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    protected $fillable = [
        'admin_id',
        'public_slug',
        'booking_type',
        'max_participants',
        'start_time',
        'end_time',
        'timezone',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'booking_type' => BookingType::class,
            'max_participants' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function workingDays(): HasMany
    {
        return $this->hasMany(WorkingDay::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function capacity(): int
    {
        return $this->booking_type === BookingType::Group
            ? max(1, (int) $this->max_participants)
            : 1;
    }
}
