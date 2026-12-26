<?php

namespace App\Http\Requests\Auth;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SendCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $this->merge(['phone' => Phone::normalize((string) $this->input('phone'))]);
        }
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+7\d{10}$/'],
            'intent' => ['required', Rule::in(['login', 'register_admin', 'booking'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->filled('phone') && ! Phone::isValid((string) $this->input('phone'))) {
                $validator->errors()->add('phone', 'Укажите корректный номер телефона.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'Укажите номер телефона.',
            'phone.regex' => 'Укажите корректный номер телефона.',
            'intent.required' => 'Укажите сценарий подтверждения.',
            'intent.in' => 'Некорректный сценарий подтверждения.',
        ];
    }
}
