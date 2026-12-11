<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = now();

        $usuarios = [
            ['Uriel', 'Usuario', 'usuario@alpha.com', 'usuario123', 2],
            ['Lucía', 'Lector',  'lector@alpha.com',  'lector123',  3],
            ['Ana',   'Martínez', 'ana@alpha.com',    'usuario123', 2],
            ['Luis',  'Hernández', 'luis@alpha.com',  'usuario123', 2],
        ];

        $ids = [];
        foreach ($usuarios as [$nombre, $apellido, $correo, $pass, $rol]) {
            DB::table('usuario')->updateOrInsert(['correoUsr' => $correo], [
                'nombreUsr' => $nombre, 'apellidoP' => $apellido, 'apellidoM' => null,
                'calle' => 'Calle Demo 1', 'colonia' => 'Centro', 'idCiudad' => 1,
                'telefonoUsr' => '5550000000', 'contrasena' => Hash::make($pass),
                'idTipoUsr' => $rol, 'idEstadoUsr' => 1, 'intentos_fallidos' => 0,
                'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
            $ids[$correo] = DB::table('usuario')->where('correoUsr', $correo)->value('idUsr');
        }

        $libros = [
            ['978-0001', 'Cien años de soledad', 'Gabriel García Márquez', 'Sudamericana', 1967, 1, 3],
            ['978-0002', 'Pedro Páramo',          'Juan Rulfo',             'FCE',          1955, 1, 2],
            ['978-0003', 'Breve historia del tiempo', 'Stephen Hawking',    'Crítica',      1988, 2, 2],
            ['978-0004', 'Cosmos',                'Carl Sagan',             'Planeta',      1980, 2, 1],
            ['978-0005', 'Sapiens',               'Yuval Noah Harari',      'Debate',       2011, 3, 2],
            ['978-0006', 'El Hobbit',             'J. R. R. Tolkien',       'Minotauro',    1937, 4, 2],
            ['978-0007', 'Harry Potter y la piedra filosofal', 'J. K. Rowling', 'Salamandra', 1997, 4, 1],
            ['978-0008', 'Steve Jobs',            'Walter Isaacson',        'Debate',       2011, 5, 1],
            ['978-0009', 'El amor en los tiempos del cólera', 'Gabriel García Márquez', 'Oveja Negra', 1985, 1, 2],
        ];

        foreach ($libros as $i => [$isbn, $titulo, $autor, $editorial, $anio, $genero, $cantidad]) {
            DB::table('libro')->updateOrInsert(['isbn' => $isbn], [
                'titulo' => $titulo, 'autor' => $autor, 'editorial' => $editorial, 'anioPubli' => $anio,
                'edicion' => '1a', 'idGenero' => $genero, 'cantidad' => $cantidad, 'idEstadoLibro' => 1,
                'fotoUsr' => null,
                'created_at' => $ahora->copy()->subMonths(11 - $i), 'updated_at' => $ahora,
            ]);
        }

        $ana = $ids['ana@alpha.com']; $luis = $ids['luis@alpha.com']; $uriel = $ids['usuario@alpha.com'];
        $anio = $ahora->year;
        $historicos = [
            [$ana,   '978-0001', 1, 10, 0],  [$luis, '978-0001', 2, 5, 30],  [$uriel, '978-0006', 2, 20, 0],
            [$ana,   '978-0006', 3, 3, 0],   [$luis, '978-0005', 3, 15, 50], [$ana,   '978-0001', 4, 8, 0],
            [$uriel, '978-0003', 5, 2, 0],   [$luis, '978-0006', 5, 18, 20], [$ana,   '978-0007', 6, 1, 0],
            [$luis,  '978-0001', 6, 25, 40], [$uriel, '978-0002', 7, 7, 0],  [$ana,   '978-0005', 8, 12, 10],
            [$luis,  '978-0006', 9, 9, 0],   [$uriel, '978-0001', 10, 4, 0], [$ana,   '978-0008', 10, 21, 0],
            [$luis,  '978-0002', 11, 6, 60],
        ];

        foreach ($historicos as [$usr, $isbn, $mes, $dia, $multaPagada]) {
            $inicio = Carbon::create($anio, $mes, $dia);
            if ($inicio->isFuture()) continue;
            DB::table('prestamo')->insert([
                'idUsuario' => $usr, 'idLibro' => $isbn,
                'fechaPrestamo' => $inicio->toDateString(), 'fechaEntrega' => $inicio->copy()->addDays(7)->toDateString(),
                'multa' => 0, 'multaPagada' => $multaPagada, 'devuelto' => true,
                'created_at' => $inicio, 'updated_at' => $inicio->copy()->addDays(7),
            ]);
        }

        $activos = [
            [$luis, '978-0004', -12, -5],
            [$ana,  '978-0007', -3,  4],
            [$ana,  '978-0001', -2,  5],
        ];

        foreach ($activos as [$usr, $isbn, $diasInicio, $diasEntrega]) {
            DB::table('prestamo')->insert([
                'idUsuario' => $usr, 'idLibro' => $isbn,
                'fechaPrestamo' => $ahora->copy()->addDays($diasInicio)->toDateString(),
                'fechaEntrega' => $ahora->copy()->addDays($diasEntrega)->toDateString(),
                'multa' => max(0, -$diasEntrega * 10), 'multaPagada' => 0, 'devuelto' => false,
                'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
            DB::table('libro')->where('isbn', $isbn)->decrement('cantidad');
            if (DB::table('libro')->where('isbn', $isbn)->value('cantidad') <= 0) {
                DB::table('libro')->where('isbn', $isbn)->update(['idEstadoLibro' => 2]);
            }
        }
    }
}
