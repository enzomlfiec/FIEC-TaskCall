<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('chamados')
            ->where('triagem_status', 'recusado')
            ->where('status', '!=', 'recusado')
            ->update(['status' => 'recusado']);
    }

    public function down(): void
    {
        // Preserva os registros existentes sem reversão destrutiva.
    }
};
