<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'working_days' => ['required', 'array', 'min:1'],
            'working_days.*' => ['integer', 'distinct', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'booking_type' => ['required', Rule::enum(BookingType::class)],
            'max_participants' => ['nullable', 'integer', 'min:1', 'max:100', Rule::requiredIf($this->input('booking_type') === BookingType::Group->value)],
            'timezone' => ['nullable', 'timezone'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $start = $this->input('start_time');
            $end = $this->input('end_time');

            if (! is_string($start) || ! is_string($end)) {
                return;
            }

            [$startHour, $startMinute] = array_map('intval', explode(':', $start));
            [$endHour, $endMinute] = array_map('intval', explode(':', $end));
            $minutes = ($endHour * 60 + $endMinute) - ($startHour * 60 + $startMinute);

            if ($minutes < 60) {
                $validator->errors()->add('end_time', 'Рабочий день должен вмещать хотя бы один слот длительностью 60 минут.');
            }

            if ($this->input('booking_type') === BookingType::Group->value) {
                $capacity = (int) $this->input('max_participants');
                if ($capacity < 2) {
                    $validator->errors()->add('max_participants', 'Для групповой записи нужно минимум 2 места.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'working_days.required' => 'Выберите хотя бы один рабочий день.',
            'working_days.min' => 'Выберите хотя бы один рабочий день.',
            'start_time.required' => 'Укажите время начала рабочего дня.',
            'end_time.required' => 'Укажите время окончания рабочего дня.',
            'end_time.after' => 'Время окончания должно быть позже времени начала.',
            'booking_type.required' => 'Выберите формат записи.',
            'max_participants.required' => 'Укажите максимальное количество участников.',
            'max_participants.min' => 'Для групповой записи нужно минимум 2 места.',
        ];
    }
}
