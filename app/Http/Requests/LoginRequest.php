<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required_without:login', 'nullable', 'string'],
            'login'    => ['required_without:username', 'nullable', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'username' => 'username atau email',
            'login'    => 'username atau email',
            'password' => 'password',
        ];
    }

    public function messages(): array
    {
        return [
            'username.required_without' => 'Kolom username atau email wajib diisi.',
            'login.required_without'    => 'Kolom username atau email wajib diisi.',
            'password.required'         => 'Password wajib diisi.',
        ];
    }
}