<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $roles = [
            1 => ['Bibliotecario', 'Administra libros, usuarios, préstamos, multas, reservas y reportes'],
            2 => ['Usuario',       'Puede consultar el catálogo, ver sus préstamos y apartar libros'],
            3 => ['Lector',        'Solo puede consultar el catálogo y su perfil'],
        ];

        foreach ($roles as $id => [$nombre, $descripcion]) {
            DB::table('tipo_usuario')->where('idTipoUsr', $id)
                ->update(['nombreTipo' => $nombre, 'descripcion' => $descripcion, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        $anteriores = [1 => 'Administrador', 2 => 'Registrado', 3 => 'No registrado'];

        foreach ($anteriores as $id => $nombre) {
            DB::table('tipo_usuario')->where('idTipoUsr', $id)->update(['nombreTipo' => $nombre]);
        }
    }
};
