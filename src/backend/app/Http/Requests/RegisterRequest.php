<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => 'required|string|min:2|max:100',
            'email' => [
                'required',
                'email',
                'max:100',
                'unique:usuarios,email',
                'regex:/@fiec\.edu\.br$/i',
            ],
            'senha' => 'required|string|min:8',
            'rm' => 'nullable|string|max:20',
            'iuid_usuario' => 'nullable|integer',
        ];
    }

    public function messages(): array
    {
        return [
            'email.regex' => 'Utilize um e-mail institucional do domínio @fiec.edu.br.',
            'email.unique' => 'Este e-mail já está cadastrado.',
            'senha.min' => 'A senha deve possuir no mínimo 8 caracteres.',
        ];
    }
}
