<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach ([
            'personal_access_tokens',
            'chamados',
            'usuarios',
            'equipamentos',
            'computador',
            'sala',
        ] as $tabela) {
            if (Schema::hasTable($tabela)) {
                DB::table($tabela)->truncate();
            }
        }

        Schema::enableForeignKeyConstraints();

        $this->call([
            SalaSeeder::class,
            ComputadorSeeder::class,
            EquipamentoSeeder::class,
            MasterUsersSeeder::class,
            DemoDadosSeeder::class,
        ]);
    }
}
