<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\VerificationCode;
use App\Support\Phone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function sendCode(string $phone, string $intent): array
    {
        $phone = Phone::normalize($phone);
        $user = User::query()->where('phone', $phone)->first();

        if ($intent === 'login' && $user === null) {
            throw ValidationException::withMessages([
                'phone' => ['Пользователь с таким номером не найден. Зарегистрируйтесь или запишитесь по публичной ссылке.'],
            ]);
        }

        if ($intent === 'register_admin' && $user !== null) {
            throw ValidationException::withMessages([
                'phone' => ['Этот номер уже зарегистрирован. Войдите в систему.'],
            ]);
        }

        if ($intent === 'booking' && $user?->isAdmin()) {
            throw ValidationException::withMessages([
                'phone' => ['Этот номер принадлежит администратору. Для записи используйте номер клиента.'],
            ]);
        }

        VerificationCode::query()
            ->where('phone', $phone)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $code = (string) config('slotly.test_code');

        VerificationCode::query()->create([
            'phone' => $phone,
            'intent' => $intent,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes((int) config('slotly.code_ttl_minutes')),
        ]);

        return [
            'phone' => $phone,
            'expires_in' => (int) config('slotly.code_ttl_minutes') * 60,
            'test_mode' => true,
        ];
    }

    /**
     * @param  array{phone: string, code: string, intent: string, first_name?: string|null, last_name?: string|null, business_name?: string|null}  $payload
     */
    public function verifyCode(array $payload): User
    {
        $phone = Phone::normalize($payload['phone']);
        $intent = $payload['intent'];

        $record = VerificationCode::query()
            ->where('phone', $phone)
            ->where('intent', $intent)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if ($record === null || $record->expires_at->isPast() || ! Hash::check($payload['code'], $record->code_hash)) {
            throw ValidationException::withMessages([
                'code' => ['Неверный или просроченный код подтверждения.'],
            ]);
        }

        $user = match ($intent) {
            'register_admin' => $this->registerAdmin($phone, $payload),
            'login' => $this->loginExisting($phone),
            'booking' => $this->ensureClient($phone, $payload),
            default => throw ValidationException::withMessages([
                'intent' => ['Некорректный сценарий подтверждения.'],
            ]),
        };

        $record->update(['consumed_at' => now()]);

        $user->forceFill(['phone_verified_at' => now()])->save();

        Auth::guard('web')->login($user, true);
        Auth::shouldUse('web');
        request()->session()->regenerate();

        return $user->fresh();
    }

    public function logout(): void
    {
        Auth::guard('web')->logout();
        Auth::forgetGuards();

        if (request()->hasSession()) {
            request()->session()->invalidate();
            request()->session()->regenerateToken();
        }
    }

    /**
     * @param  array{first_name?: string|null, last_name?: string|null, business_name?: string|null}  $payload
     */
    private function registerAdmin(string $phone, array $payload): User
    {
        if (User::query()->where('phone', $phone)->exists()) {
            throw ValidationException::withMessages([
                'phone' => ['Этот номер уже зарегистрирован.'],
            ]);
        }

        return User::query()->create([
            'first_name' => $payload['first_name'],
            'last_name' => $payload['last_name'],
            'phone' => $phone,
            'business_name' => $payload['business_name'] ?? null,
            'role' => UserRole::Admin,
            'phone_verified_at' => now(),
        ]);
    }

    private function loginExisting(string $phone): User
    {
        $user = User::query()->where('phone', $phone)->first();

        if ($user === null) {
            throw ValidationException::withMessages([
                'phone' => ['Пользователь с таким номером не найден.'],
            ]);
        }

        return $user;
    }

    /**
     * @param  array{first_name?: string|null, last_name?: string|null}  $payload
     */
    private function ensureClient(string $phone, array $payload): User
    {
        $user = User::query()->where('phone', $phone)->first();

        if ($user?->isAdmin()) {
            throw ValidationException::withMessages([
                'phone' => ['Этот номер принадлежит администратору.'],
            ]);
        }

        if ($user !== null) {
            return $user;
        }

        if (blank($payload['first_name'] ?? null) || blank($payload['last_name'] ?? null)) {
            throw ValidationException::withMessages([
                'first_name' => ['Укажите имя и фамилию для новой записи.'],
            ]);
        }

        return User::query()->create([
            'first_name' => $payload['first_name'],
            'last_name' => $payload['last_name'],
            'phone' => $phone,
            'role' => UserRole::Client,
            'phone_verified_at' => now(),
        ]);
    }
}
