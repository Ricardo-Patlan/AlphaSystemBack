<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GeneroSeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();

        DB::table('genero')->truncate();

        Schema::enableForeignKeyConstraints();

        DB::table('genero')->insert([
            ['nombreGenero' => 'Ficción'],
            ['nombreGenero' => 'Ciencia'],
            ['nombreGenero' => 'Historia'],
            ['nombreGenero' => 'Fantasía'],
            ['nombreGenero' => 'Biografía'],
        ]);
    }
}
