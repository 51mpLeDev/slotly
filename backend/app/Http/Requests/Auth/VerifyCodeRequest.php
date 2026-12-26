<?php

namespace App\Http\Requests\Auth;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class VerifyCodeRequest extends FormRequest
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
            'code' => ['required', 'string', 'size:4'],
            'intent' => ['required', Rule::in(['login', 'register_admin', 'booking'])],
            'first_name' => ['nullable', 'string', 'max:100', Rule::requiredIf($this->input('intent') === 'register_admin')],
            'last_name' => ['nullable', 'string', 'max:100', Rule::requiredIf($this->input('intent') === 'register_admin')],
            'business_name' => ['nullable', 'string', 'max:150'],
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
            'code.required' => 'Введите код подтверждения.',
            'code.size' => 'Код подтверждения состоит из 4 цифр.',
            'first_name.required' => 'Укажите имя.',
            'last_name.required' => 'Укажите фамилию.',
        ];
    }
}
