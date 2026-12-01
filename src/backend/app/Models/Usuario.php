<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'usuarios';

    protected $primaryKey = 'id_usuario';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'iuid_usuario',
        'nome',
        'email',
        'senha',
        'cod_responsavel',
        'funcao',
        'perfil',
        'possui_rm',
        'ativo',
        'ultimo_acesso_em',
    ];

    protected $hidden = [
        'senha',
        'iuid_usuario',
        'cod_responsavel',
    ];

    protected $casts = [
        'possui_rm' => 'boolean',
        'ativo' => 'boolean',
        'ultimo_acesso_em' => 'datetime',
    ];

    protected $appends = [
        'rm',
    ];

    public function getAuthPasswordName(): string
    {
        return 'senha';
    }

    /**
     * Expõe o RM apenas quando o usuário possui RM real (nunca expõe identificador interno de professor).
     */
    public function getRmAttribute(): ?string
    {
        if (!$this->possui_rm || $this->iuid_usuario === null) {
            return null;
        }

        $localPart = explode('@', (string) ($this->email ?? ''))[0] ?? '';
        if (preg_match('/(\d+)/', $localPart, $match) && (int) $match[1] === (int) $this->iuid_usuario) {
            return $match[1];
        }

        return str_pad((string) $this->iuid_usuario, 5, '0', STR_PAD_LEFT);
    }

    public function isEquipeTi(): bool
    {
        return $this->perfil === 'ti';
    }

    public function chamados(): HasMany
    {
        return $this->hasMany(Chamado::class, 'id_usuario', 'id_usuario');
    }
}
