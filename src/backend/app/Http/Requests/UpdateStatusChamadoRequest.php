<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class UpdateStatusChamadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isEquipeTi();
    }

    protected function failedAuthorization(): void
    {
        throw new AccessDeniedHttpException('Somente a equipe de TI autorizada pode alterar o status oficial do atendimento.');
    }

    public function rules(): array
    {
        return [
            'status' => 'required|in:emProgresso,resolvido',
        ];
    }
}
