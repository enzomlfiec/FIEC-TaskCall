<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SalaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $salas = [
            ['num_sala' => 10, 'predio' => 'Bloco A'],
            ['num_sala' => 14, 'predio' => 'Bloco A'],
            ['num_sala' => 21, 'predio' => 'Bloco A'],
            ['num_sala' => 25, 'predio' => 'Bloco A'],
            ['num_sala' => 28, 'predio' => 'Bloco A'],
            ['num_sala' => 30, 'predio' => 'Bloco A'],
            ['num_sala' => 32, 'predio' => 'Bloco B'],
            ['num_sala' => 35, 'predio' => 'Bloco B'],
            ['num_sala' => 36, 'predio' => 'Bloco B'],
            ['num_sala' => 38, 'predio' => 'Bloco B'],
            ['num_sala' => 39, 'predio' => 'Bloco B'],
            ['num_sala' => 40, 'predio' => 'Bloco B'],
        ];

        DB::table('sala')->upsert($salas, ['num_sala'], ['predio']);
    }
}
