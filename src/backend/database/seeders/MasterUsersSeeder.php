<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MasterUsersSeeder extends Seeder
{
    public function run(): void
    {
        // Conta oficial da Coordenadora Ana Picolomini (idempotente)
        $ana = Usuario::where('email', 'ana.picolomini@fiec.edu.br')->first();

        if (!$ana) {
            $iuidInterno = 9000000;
            while (Usuario::where('iuid_usuario', $iuidInterno)->exists()) {
                $iuidInterno++;
            }

            $ana = Usuario::create([
                'nome' => 'Ana Picolomini',
                'iuid_usuario' => $iuidInterno,
                'email' => 'ana.picolomini@fiec.edu.br',
                'senha' => Hash::make('admin1234'),
                'cod_responsavel' => 0,
                'funcao' => 'Coordenadora',
                'perfil' => 'coordenador',
                'possui_rm' => false,
                'ativo' => true,
            ]);
        } else {
            $ana->update([
                'nome' => 'Ana Picolomini',
                'funcao' => 'Coordenadora',
                'perfil' => 'coordenador',
                'possui_rm' => false,
                'ativo' => true,
            ]);
        }

        $anaId = $ana->id_usuario;

        // Garantir cod_responsavel = id_usuario da Ana Picolomini para todos os usuários
        Usuario::query()->update(['cod_responsavel' => $anaId]);
    }
}
