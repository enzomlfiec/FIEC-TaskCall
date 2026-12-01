<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Migrar registros existentes com segurança para o fluxo oficial de 4 estados:
        // emAnalise -> naoVisualizado -> emProgresso -> resolvido
        DB::table('chamados')
            ->where('status', 'pendente')
            ->where('triagem_status', 'aprovado')
            ->update(['status' => 'naoVisualizado']);

        DB::table('chamados')
            ->where('status', 'pendente')
            ->where(function ($query) {
                $query->whereNull('triagem_status')
                    ->orWhere('triagem_status', '!=', 'aprovado');
            })
            ->update(['status' => 'emAnalise']);

        DB::table('chamados')
            ->whereIn('status', ['supervisionando', 'supervisionado', 'emAtendimento'])
            ->update(['status' => 'emProgresso']);
    }

    public function down(): void
    {
        //
    }
};
