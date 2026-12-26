<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_codes', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->index();
            $table->string('intent', 32);
            $table->string('code_hash');
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('public_slug', 64)->unique();
            $table->string('booking_type', 20);
            $table->unsignedSmallInteger('max_participants')->default(1);
            $table->time('start_time');
            $table->time('end_time');
            $table->string('timezone', 64)->default('Asia/Dushanbe');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('working_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->timestamps();

            $table->unique(['schedule_id', 'day_of_week']);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->date('booking_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status', 20)->default('confirmed');
            $table->timestamps();

            $table->index(['schedule_id', 'booking_date', 'start_time', 'status'], 'bookings_slot_status_index');
            $table->index(['client_id', 'status']);
            $table->index(['admin_id', 'booking_date']);
        });

        // Portable occupancy rows. A unique seat per slot prevents overbooking
        // on SQLite, MySQL and PostgreSQL without relying on gap locks.
        Schema::create('booking_seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
            $table->date('booking_date');
            $table->time('start_time');
            $table->unsignedSmallInteger('seat_number');
            $table->timestamps();

            $table->unique(
                ['schedule_id', 'booking_date', 'start_time', 'seat_number'],
                'booking_seats_slot_seat_unique'
            );
        });

        Schema::create('webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('event', 64);
            $table->json('payload');
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->text('response_body')->nullable();
            $table->string('status', 20);
            $table->timestamps();

            $table->index(['booking_id', 'event']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_logs');
        Schema::dropIfExists('booking_seats');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('working_days');
        Schema::dropIfExists('schedules');
        Schema::dropIfExists('verification_codes');
    }
};
