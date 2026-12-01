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
            'login' => 'nullable|string|max:100',
            'email' => 'nullable|string|max:100',
            'senha' => 'required|string',
        ];
    }
}
