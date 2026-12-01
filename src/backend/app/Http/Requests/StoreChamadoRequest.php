<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class StoreChamadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->perfil, ['usuario', 'coordenador'], true);
    }

    protected function failedAuthorization(): void
    {
        throw new AccessDeniedHttpException('Apenas solicitantes e a coordenação podem abrir novos chamados.');
    }

    public function rules(): array
    {
        return [
            'titulo' => 'required|string|max:100',
            'sala' => 'required|integer|min:1|max:40',
            'categoria' => 'required|string|max:30',
            'dispositivo' => 'required|string|max:100',
            'descricao' => 'required|string|max:150',
            'prioridade' => 'nullable|in:Regular,URGENTE',
            'chamado_origem_id' => 'nullable|integer|exists:chamados,cod_chamado',
        ];
    }

    public function messages(): array
    {
        return [
            'titulo.required' => 'O título do chamado é obrigatório.',
            'sala.required' => 'O número da sala é obrigatório.',
            'sala.integer' => 'O número da sala deve ser um valor numérico.',
            'sala.min' => 'O número da sala deve estar entre 1 e 40.',
            'sala.max' => 'O número da sala deve estar entre 1 e 40.',
            'categoria.required' => 'Selecione uma categoria.',
            'dispositivo.required' => 'Informe o dispositivo.',
            'descricao.required' => 'A descrição do problema é obrigatória.',
            'descricao.max' => 'A descrição deve ter no máximo 150 caracteres.',
        ];
    }
}
