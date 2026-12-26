<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Schedule;
use App\Models\User;
use App\Models\WebhookLog;
use App\Models\WorkingDay;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SlotlyApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-24 09:30:00', 'Asia/Dushanbe'));
        Http::fake([
            'https://hooks.slotly.test/*' => Http::response(['ok' => true], 200),
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_admin_can_register_with_phone_code(): void
    {
        $this->postJson('/api/auth/send-code', [
            'phone' => '+79000000001',
            'intent' => 'register_admin',
        ])->assertOk()->assertJsonPath('success', true);

        $this->postJson('/api/auth/verify-code', [
            'phone' => '+79000000001',
            'code' => '0000',
            'intent' => 'register_admin',
            'first_name' => 'Алина',
            'last_name' => 'Каримова',
            'business_name' => 'Студия',
        ])->assertOk()
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonPath('data.phone', '+79000000001');

        $this->assertDatabaseHas('users', [
            'phone' => '+79000000001',
            'role' => UserRole::Admin->value,
        ]);

        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.role', 'admin');
    }

    public function test_client_can_login_with_phone_code(): void
    {
        User::factory()->client()->create([
            'phone' => '+79000000011',
            'first_name' => 'Иван',
            'last_name' => 'Петров',
        ]);

        $this->postJson('/api/auth/send-code', [
            'phone' => '+79000000011',
            'intent' => 'login',
        ])->assertOk();

        $this->postJson('/api/auth/verify-code', [
            'phone' => '+79000000011',
            'code' => '0000',
            'intent' => 'login',
        ])->assertOk()->assertJsonPath('data.role', 'client');

        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.phone', '+79000000011');

        $this->postJson('/api/auth/logout')->assertOk();
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_admin_can_create_schedule_and_receive_public_slug(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->postJson('/api/admin/schedule', $this->schedulePayload());

        $response->assertCreated()
            ->assertJsonPath('data.booking_type', 'group')
            ->assertJsonPath('data.max_participants', 3);

        $this->assertNotEmpty($response->json('data.public_slug'));
        $this->assertDatabaseHas('schedules', ['admin_id' => $admin->id]);
    }

    public function test_admin_can_create_individual_schedule_with_frontend_capacity(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->postJson('/api/admin/schedule', [
            'working_days' => [1, 2, 3, 4, 5],
            'start_time' => '09:00',
            'end_time' => '18:00',
            'booking_type' => 'individual',
            'max_participants' => 1,
            'timezone' => 'Asia/Dushanbe',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.booking_type', 'individual')
            ->assertJsonPath('data.max_participants', 1);

        $this->actingAs($admin)->getJson('/api/admin/schedule')
            ->assertOk()
            ->assertJsonPath('data.booking_type', 'individual')
            ->assertJsonPath('data.max_participants', 1);
    }

    public function test_group_schedule_still_requires_at_least_two_seats(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->postJson('/api/admin/schedule', [
            'working_days' => [1, 2, 3, 4, 5],
            'start_time' => '09:00',
            'end_time' => '18:00',
            'booking_type' => 'group',
            'max_participants' => 1,
            'timezone' => 'Asia/Dushanbe',
        ])->assertStatus(422)->assertJsonPath('errors.max_participants.0', 'Для групповой записи нужно минимум 2 места.');
    }

    public function test_availability_returns_only_open_slots(): void
    {
        [$admin, $schedule] = $this->adminWithSchedule();

        $response = $this->getJson('/api/public/'.$schedule->public_slug.'/availability');

        $response->assertOk();
        $dates = $response->json('data.dates');
        $this->assertNotEmpty($dates);

        $today = collect($dates)->firstWhere('date', '2026-12-24');
        $this->assertNotNull($today);
        $starts = collect($today['slots'])->pluck('start_time');
        $this->assertFalse($starts->contains('09:00'));
        $this->assertTrue($starts->contains('10:00'));
        $this->assertTrue($starts->contains('11:00'));

        $slot = collect($today['slots'])->firstWhere('start_time', '10:00');
        $this->assertSame(3, $slot['remaining']);
    }

    public function test_individual_booking_allows_only_one_client(): void
    {
        [, $schedule] = $this->adminWithSchedule(BookingType::Individual, 1);
        $first = User::factory()->client()->create();
        $second = User::factory()->client()->create();

        $this->actingAs($first)->postJson('/api/public/'.$schedule->public_slug.'/book', [
            'date' => '2026-12-25',
            'start_time' => '10:00',
        ])->assertCreated();

        $this->actingAs($second)->postJson('/api/public/'.$schedule->public_slug.'/book', [
            'date' => '2026-12-25',
            'start_time' => '10:00',
        ])->assertStatus(409);

        $this->assertSame(1, Booking::query()->where('status', BookingStatus::Confirmed)->count());
    }

    public function test_group_booking_allows_multiple_clients_until_capacity(): void
    {
        [, $schedule] = $this->adminWithSchedule(BookingType::Group, 3);

        foreach (range(1, 3) as $index) {
            $client = User::factory()->client()->create();
            $this->actingAs($client)->postJson('/api/public/'.$schedule->public_slug.'/book', [
                'date' => '2026-12-25',
                'start_time' => '10:00',
            ])->assertCreated();
        }

        $availability = $this->getJson('/api/public/'.$schedule->public_slug.'/availability')->json('data.dates');
        $day = collect($availability)->firstWhere('date', '2026-12-25');
        $this->assertNull(collect($day['slots'] ?? [])->firstWhere('start_time', '10:00'));
    }

    public function test_group_booking_rejects_capacity_overflow(): void
    {
        [, $schedule] = $this->adminWithSchedule(BookingType::Group, 3);

        foreach (range(1, 3) as $index) {
            $this->actingAs(User::factory()->client()->create())->postJson('/api/public/'.$schedule->public_slug.'/book', [
                'date' => '2026-12-25',
                'start_time' => '10:00',
            ])->assertCreated();
        }

        $this->actingAs(User::factory()->client()->create())->postJson('/api/public/'.$schedule->public_slug.'/book', [
            'date' => '2026-12-25',
            'start_time' => '10:00',
        ])->assertStatus(409)->assertJsonPath('message', 'На это время мест нет.');
    }

    public function test_same_client_cannot_book_the_same_slot_twice(): void
    {
        [, $schedule] = $this->adminWithSchedule(BookingType::Group, 3);
        $client = User::factory()->client()->create();

        $this->actingAs($client)->postJson('/api/public/'.$schedule->public_slug.'/book', [
            'date' => '2026-12-25',
            'start_time' => '10:00',
        ])->assertCreated();

        $this->actingAs($client)->postJson('/api/public/'.$schedule->public_slug.'/book', [
            'date' => '2026-12-25',
            'start_time' => '10:00',
        ])->assertStatus(409);
    }

    public function test_client_can_cancel_own_booking(): void
    {
        [, $schedule] = $this->adminWithSchedule();
        $client = User::factory()->client()->create();

        $bookingId = $this->actingAs($client)->postJson('/api/public/'.$schedule->public_slug.'/book', [
            'date' => '2026-12-25',
            'start_time' => '10:00',
        ])->json('data.id');

        $this->actingAs($client)->postJson('/api/client/bookings/'.$bookingId.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'status' => BookingStatus::Cancelled->value,
        ]);
        $this->assertDatabaseMissing('booking_seats', ['booking_id' => $bookingId]);
    }

    public function test_cancelled_booking_frees_the_slot_again(): void
    {
        [, $schedule] = $this->adminWithSchedule(BookingType::Group, 1 + 2);
        $clients = User::factory()->client()->count(3)->create();

        $ids = [];
        foreach ($clients as $client) {
            $ids[] = $this->actingAs($client)->postJson('/api/public/'.$schedule->public_slug.'/book', [
                'date' => '2026-12-25',
                'start_time' => '10:00',
            ])->json('data.id');
        }

        $fourth = User::factory()->client()->create();
        $this->actingAs($fourth)->postJson('/api/public/'.$schedule->public_slug.'/book', [
            'date' => '2026-12-25',
            'start_time' => '10:00',
        ])->assertStatus(409);

        $this->actingAs($clients[0])->postJson('/api/client/bookings/'.$ids[0].'/cancel')->assertOk();

        $this->actingAs($fourth)->postJson('/api/public/'.$schedule->public_slug.'/book', [
            'date' => '2026-12-25',
            'start_time' => '10:00',
        ])->assertCreated();
    }

    public function test_client_cannot_cancel_past_booking(): void
    {
        [, $schedule] = $this->adminWithSchedule();
        $client = User::factory()->client()->create();

        $booking = Booking::query()->create([
            'schedule_id' => $schedule->id,
            'admin_id' => $schedule->admin_id,
            'client_id' => $client->id,
            'booking_date' => '2026-12-23',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => BookingStatus::Confirmed,
        ]);

        $this->actingAs($client)->postJson('/api/client/bookings/'.$booking->id.'/cancel')
            ->assertStatus(422)
            ->assertJsonPath('errors.booking.0', 'Нельзя отменить прошедшую запись.');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => BookingStatus::Confirmed->value,
        ]);
    }

    public function test_past_slot_cannot_be_booked(): void
    {
        [, $schedule] = $this->adminWithSchedule();
        $client = User::factory()->client()->create();

        $this->actingAs($client)->postJson('/api/public/'.$schedule->public_slug.'/book', [
            'date' => '2026-12-23',
            'start_time' => '10:00',
        ])->assertStatus(409);
    }

    public function test_protected_endpoints_require_authentication_and_role(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
        $this->getJson('/api/admin/schedule')->assertUnauthorized();
        $this->getJson('/api/admin/bookings')->assertUnauthorized();
        $this->getJson('/api/client/bookings')->assertUnauthorized();

        $admin = User::factory()->admin()->create();
        $client = User::factory()->client()->create();

        $this->actingAs($admin)->getJson('/api/client/bookings')->assertForbidden();
        $this->actingAs($client)->getJson('/api/admin/schedule')->assertForbidden();
        $this->actingAs($client)->getJson('/api/admin/bookings')->assertForbidden();
    }

    public function test_admin_sees_only_own_bookings(): void
    {
        [, $firstSchedule] = $this->adminWithSchedule();
        [$secondAdmin, $secondSchedule] = $this->adminWithSchedule();
        $firstClient = User::factory()->client()->create();
        $secondClient = User::factory()->client()->create();

        $firstId = $this->actingAs($firstClient)->postJson('/api/public/'.$firstSchedule->public_slug.'/book', [
            'date' => '2026-12-25',
            'start_time' => '10:00',
        ])->json('data.id');

        $secondId = $this->actingAs($secondClient)->postJson('/api/public/'.$secondSchedule->public_slug.'/book', [
            'date' => '2026-12-25',
            'start_time' => '10:00',
        ])->json('data.id');

        $firstAdminBookings = collect($this->actingAs($firstSchedule->admin)->getJson('/api/admin/bookings')->json('data'))->pluck('id');
        $secondAdminBookings = collect($this->actingAs($secondAdmin)->getJson('/api/admin/bookings')->json('data'))->pluck('id');

        $this->assertTrue($firstAdminBookings->contains($firstId));
        $this->assertFalse($firstAdminBookings->contains($secondId));
        $this->assertTrue($secondAdminBookings->contains($secondId));
        $this->assertFalse($secondAdminBookings->contains($firstId));
    }

    public function test_client_cannot_cancel_someone_elses_booking(): void
    {
        [, $schedule] = $this->adminWithSchedule();
        $owner = User::factory()->client()->create();
        $stranger = User::factory()->client()->create();

        $bookingId = $this->actingAs($owner)->postJson('/api/public/'.$schedule->public_slug.'/book', [
            'date' => '2026-12-25',
            'start_time' => '10:00',
        ])->json('data.id');

        $this->actingAs($stranger)->postJson('/api/client/bookings/'.$bookingId.'/cancel')
            ->assertForbidden();

        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'status' => BookingStatus::Confirmed->value,
        ]);
    }

    public function test_booking_sends_webhook(): void
    {
        [, $schedule] = $this->adminWithSchedule();
        $client = User::factory()->client()->create(['first_name' => 'Ivan', 'phone' => '+79000000099']);

        $bookingId = $this->actingAs($client)->postJson('/api/public/'.$schedule->public_slug.'/book', [
            'date' => '2026-12-25',
            'start_time' => '10:00',
        ])->assertCreated()->json('data.id');

        Http::assertSent(function ($request) use ($bookingId) {
            return $request->url() === 'https://hooks.slotly.test/booking'
                && $request['event'] === 'booking.created'
                && $request['data']['booking_id'] === $bookingId
                && $request['data']['client_name'] === 'Ivan';
        });

        $this->assertDatabaseHas('webhook_logs', [
            'booking_id' => $bookingId,
            'event' => 'booking.created',
            'status' => 'success',
        ]);
    }

    public function test_webhook_failure_does_not_cancel_booking(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake([
            'https://hooks.slotly.test/*' => Http::response('upstream error', 500),
        ]);

        [, $schedule] = $this->adminWithSchedule();
        $client = User::factory()->client()->create();

        $bookingId = $this->actingAs($client)->postJson('/api/public/'.$schedule->public_slug.'/book', [
            'date' => '2026-12-25',
            'start_time' => '10:00',
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'status' => BookingStatus::Confirmed->value,
        ]);
        $this->assertDatabaseHas('webhook_logs', [
            'booking_id' => $bookingId,
            'status' => 'failed',
            'response_status' => 500,
        ]);
    }

    public function test_empty_webhook_url_uses_local_simulation(): void
    {
        config(['slotly.webhook_url' => null]);

        [, $schedule] = $this->adminWithSchedule();
        $client = User::factory()->client()->create();

        $bookingId = $this->actingAs($client)->postJson('/api/public/'.$schedule->public_slug.'/book', [
            'date' => '2026-12-25',
            'start_time' => '10:00',
        ])->assertCreated()->json('data.id');

        Http::assertNothingSent();
        $this->assertTrue(WebhookLog::query()->where('booking_id', $bookingId)->where('status', 'simulated')->exists());
    }

    /**
     * @return array{0: User, 1: Schedule}
     */
    private function adminWithSchedule(BookingType $type = BookingType::Group, int $capacity = 3): array
    {
        $admin = User::factory()->admin()->create();
        $schedule = Schedule::query()->create([
            'admin_id' => $admin->id,
            'public_slug' => 'studio-'.$admin->id,
            'booking_type' => $type,
            'max_participants' => $type === BookingType::Group ? $capacity : 1,
            'start_time' => '09:00:00',
            'end_time' => '12:00:00',
            'timezone' => 'Asia/Dushanbe',
            'is_active' => true,
        ]);

        foreach (range(1, 7) as $day) {
            WorkingDay::query()->create([
                'schedule_id' => $schedule->id,
                'day_of_week' => $day,
            ]);
        }

        return [$admin, $schedule->load('workingDays')];
    }

    private function schedulePayload(): array
    {
        return [
            'working_days' => [1, 2, 3, 4, 5],
            'start_time' => '09:00',
            'end_time' => '18:00',
            'booking_type' => 'group',
            'max_participants' => 3,
            'timezone' => 'Asia/Dushanbe',
        ];
    }
}
