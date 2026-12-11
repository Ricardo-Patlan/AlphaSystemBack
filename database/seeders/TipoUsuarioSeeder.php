<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TipoUsuarioSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('tipo_usuario')->insert([
            [
                'nombreTipo'  => 'Bibliotecario',
                'descripcion' => 'Administra libros, usuarios, préstamos, multas, reservas y reportes',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'nombreTipo'  => 'Usuario',
                'descripcion' => 'Puede consultar el catálogo, ver sus préstamos y apartar libros',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'nombreTipo'  => 'Lector',
                'descripcion' => 'Solo puede consultar el catálogo y su perfil',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
        ]);
    }
}
    