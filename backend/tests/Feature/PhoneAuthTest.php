<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhoneAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_register_with_masked_russian_phone(): void
    {
        $this->postJson('/api/auth/send-code', [
            'phone' => '+7 (999) 123-45-67',
            'intent' => 'register_admin',
        ])->assertOk()->assertJsonPath('data.phone', '+79991234567');

        $this->postJson('/api/auth/verify-code', [
            'phone' => '+7 (999) 123-45-67',
            'code' => '0000',
            'intent' => 'register_admin',
            'first_name' => 'Мария',
            'last_name' => 'Иванова',
        ])->assertOk()
            ->assertJsonPath('data.phone', '+79991234567');

        $this->assertDatabaseHas('users', [
            'phone' => '+79991234567',
            'role' => UserRole::Admin->value,
        ]);
    }

    public function test_login_finds_user_by_equivalent_phone_formats(): void
    {
        User::factory()->client()->create([
            'phone' => '+79991234567',
            'first_name' => 'Иван',
            'last_name' => 'Петров',
        ]);

        $this->postJson('/api/auth/send-code', [
            'phone' => '8 (999) 123-45-67',
            'intent' => 'login',
        ])->assertOk();

        $this->postJson('/api/auth/verify-code', [
            'phone' => '79991234567',
            'code' => '0000',
            'intent' => 'login',
        ])->assertOk()->assertJsonPath('data.phone', '+79991234567');

        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.phone', '+79991234567');
    }

    public function test_register_rejects_duplicate_phone_in_another_format(): void
    {
        User::factory()->admin()->create(['phone' => '+79991234567']);

        $this->postJson('/api/auth/send-code', [
            'phone' => '+7 (999) 123-45-67',
            'intent' => 'register_admin',
        ])->assertStatus(422)->assertJsonPath('success', false);
    }

    public function test_invalid_phone_is_rejected(): void
    {
        $this->postJson('/api/auth/send-code', [
            'phone' => '+7 (999) 12',
            'intent' => 'login',
        ])->assertStatus(422);

        $this->postJson('/api/auth/send-code', [
            'phone' => 'not-a-phone',
            'intent' => 'login',
        ])->assertStatus(422);
    }

    public function test_foreign_and_legacy_tajik_numbers_are_rejected(): void
    {
        User::query()->create([
            'first_name' => 'Алина',
            'last_name' => 'Каримова',
            'phone' => '+992900000001',
            'role' => UserRole::Admin,
            'phone_verified_at' => now(),
        ]);

        $this->postJson('/api/auth/send-code', [
            'phone' => '+992900000001',
            'intent' => 'login',
        ])->assertStatus(422);

        $this->postJson('/api/auth/send-code', [
            'phone' => '+15551234567',
            'intent' => 'register_admin',
        ])->assertStatus(422);

        $this->postJson('/api/auth/verify-code', [
            'phone' => '+992900000001',
            'code' => '0000',
            'intent' => 'login',
        ])->assertStatus(422);
    }

    public function test_client_booking_auth_stores_normalized_phone(): void
    {
        $this->postJson('/api/auth/send-code', [
            'phone' => '+7 (900) 000-00-11',
            'intent' => 'booking',
        ])->assertOk()->assertJsonPath('data.phone', '+79000000011');

        $this->postJson('/api/auth/verify-code', [
            'phone' => '89000000011',
            'code' => '0000',
            'intent' => 'booking',
            'first_name' => 'Олег',
            'last_name' => 'Смирнов',
        ])->assertOk()->assertJsonPath('data.phone', '+79000000011');

        $this->assertSame(1, User::query()->where('phone', '+79000000011')->count());
    }

    public function test_existing_client_is_found_by_equivalent_phone(): void
    {
        User::factory()->client()->create([
            'phone' => '+79000000011',
            'first_name' => 'Иван',
            'last_name' => 'Петров',
        ]);

        $this->postJson('/api/auth/send-code', [
            'phone' => '8 (900) 000-00-11',
            'intent' => 'booking',
        ])->assertOk();

        $this->postJson('/api/auth/verify-code', [
            'phone' => '+7 (900) 000-00-11',
            'code' => '0000',
            'intent' => 'booking',
            'first_name' => 'Другое',
            'last_name' => 'Имя',
        ])->assertOk()
            ->assertJsonPath('data.phone', '+79000000011')
            ->assertJsonPath('data.first_name', 'Иван');

        $this->assertSame(1, User::query()->where('phone', '+79000000011')->count());
    }
}
