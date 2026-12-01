<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class TriagemChamadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->perfil === 'coordenador';
    }

    protected function failedAuthorization(): void
    {
        throw new AccessDeniedHttpException('Apenas a coordenação pode realizar a triagem de chamados.');
    }

    public function rules(): array
    {
        return [
            'decisao' => 'required|in:aprovado,recusado',
            'observacao' => 'nullable|string|max:500',
        ];
    }
}
