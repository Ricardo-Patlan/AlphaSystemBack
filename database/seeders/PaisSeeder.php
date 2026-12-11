<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PaisSeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();

        DB::table('pais')->truncate();

        Schema::enableForeignKeyConstraints();

        DB::table('pais')->insert([
            [
                'nombrePais' => 'México',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
