<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Substituir cargos Aluno / Estagiário por Técnico preservando usuários, IDs e relacionamentos
        DB::table('usuarios')
            ->whereRaw("LOWER(COALESCE(funcao, '')) LIKE '%aluno%' OR LOWER(COALESCE(funcao, '')) LIKE '%estagi%'")
            ->update(['funcao' => 'Técnico']);

        // 2. Normalizar prioridades antigas para exatamente duas opções: Regular e URGENTE
        DB::table('chamados')
            ->whereRaw("LOWER(TRIM(COALESCE(prioridade, ''))) IN ('muito alta', 'urgente')")
            ->update(['prioridade' => 'URGENTE']);

        DB::table('chamados')
            ->whereRaw("TRIM(COALESCE(prioridade, '')) != 'URGENTE'")
            ->update(['prioridade' => 'Regular']);

        DB::statement("ALTER TABLE chamados MODIFY prioridade VARCHAR(15) NOT NULL DEFAULT 'Regular'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE chamados MODIFY prioridade VARCHAR(15) NOT NULL DEFAULT 'Média'");
    }
};
