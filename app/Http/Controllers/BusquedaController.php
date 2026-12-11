<?php

namespace App\Http\Controllers;

use App\Models\Libro;
use App\Models\Prestamo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BusquedaController extends Controller
{
    private const ORDEN_LIBROS = [
        'titulo'    => 'titulo',
        'autor'     => 'autor',
        'anioPubli' => 'anioPubli',
        'cantidad'  => 'cantidad',
        'registro'  => 'created_at',
    ];

    private const ORDEN_PRESTAMOS = [
        'fechaPrestamo' => 'prestamo.fechaPrestamo',
        'fechaEntrega'  => 'prestamo.fechaEntrega',
        'multa'         => 'prestamo.multa',
        'titulo'        => 'libro.titulo',
        'usuario'       => 'usuario.nombreUsr',
    ];

    public function libros(Request $request)
    {
        $request->validate([
            'idGenero'      => 'nullable|integer',
            'idEstadoLibro' => 'nullable|integer',
            'desde'         => 'nullable|date',
            'hasta'         => 'nullable|date',
            'porPagina'     => 'nullable|integer|min:1|max:100',
        ]);

        $query = Libro::query()
            ->with(['genero:idGenero,nombreGenero', 'estadoLibro:idEstadoU,estadoLibro'])

            ->when($request->filled('q'), function ($q) use ($request) {
                $texto = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('titulo', 'like', $texto)
                    ->orWhere('autor', 'like', $texto)
                    ->orWhere('editorial', 'like', $texto)
                    ->orWhere('isbn', 'like', $texto));
            })
            ->when($request->filled('idGenero'), fn ($q) => $q->where('idGenero', $request->idGenero))
            ->when($request->filled('autor'), fn ($q) => $q->where('autor', 'like', '%' . $request->autor . '%'))
            ->when($request->filled('idEstadoLibro'), fn ($q) => $q->where('idEstadoLibro', $request->idEstadoLibro))
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('created_at', '>=', $request->desde))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('created_at', '<=', $request->hasta));

        [$columna, $direccion] = $this->orden($request, self::ORDEN_LIBROS, 'titulo', 'asc');

        return response()->json(
            $query->orderBy($columna, $direccion)->paginate($request->integer('porPagina', 10))
        );
    }

    public function prestamos(Request $request)
    {
        $request->validate([
            'idGenero'  => 'nullable|integer',
            'estado'    => 'nullable|in:activo,devuelto,vencido,con_multa',
            'desde'     => 'nullable|date',
            'hasta'     => 'nullable|date',
            'porPagina' => 'nullable|integer|min:1|max:100',
        ]);

        $hoy = now()->toDateString();

        $query = Prestamo::query()
            ->join('libro', 'libro.isbn', '=', 'prestamo.idLibro')
            ->join('usuario', 'usuario.idUsr', '=', 'prestamo.idUsuario')
            ->leftJoin('genero', 'genero.idGenero', '=', 'libro.idGenero')
            ->select(
                'prestamo.*',
                'libro.titulo', 'libro.autor', 'genero.nombreGenero',
                'usuario.nombreUsr', 'usuario.apellidoP', 'usuario.correoUsr'
            )

            ->when(Gate::denies('gestionar-biblioteca'),
                fn ($q) => $q->where('prestamo.idUsuario', $request->user()->idUsr))

            ->when($request->filled('q'), function ($q) use ($request) {
                $texto = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('libro.titulo', 'like', $texto)
                    ->orWhere('libro.isbn', 'like', $texto)
                    ->orWhere('usuario.nombreUsr', 'like', $texto)
                    ->orWhere('usuario.apellidoP', 'like', $texto)
                    ->orWhere('usuario.correoUsr', 'like', $texto));
            })
            ->when($request->filled('idGenero'), fn ($q) => $q->where('libro.idGenero', $request->idGenero))
            ->when($request->filled('autor'), fn ($q) => $q->where('libro.autor', 'like', '%' . $request->autor . '%'))

            ->when($request->estado === 'activo', fn ($q) => $q->where('prestamo.devuelto', false))
            ->when($request->estado === 'devuelto', fn ($q) => $q->where('prestamo.devuelto', true))
            ->when($request->estado === 'vencido', fn ($q) => $q->where('prestamo.devuelto', false)
                ->where('prestamo.fechaEntrega', '<', $hoy))
            ->when($request->estado === 'con_multa', fn ($q) => $q->where(fn ($w) => $w
                ->where('prestamo.multa', '>', 0)
                ->orWhere(fn ($v) => $v->where('prestamo.devuelto', false)->where('prestamo.fechaEntrega', '<', $hoy))))

            ->when($request->filled('desde'), fn ($q) => $q->whereDate('prestamo.fechaPrestamo', '>=', $request->desde))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('prestamo.fechaPrestamo', '<=', $request->hasta));

        [$columna, $direccion] = $this->orden($request, self::ORDEN_PRESTAMOS, 'fechaPrestamo', 'desc');

        return response()->json(
            $query->orderBy($columna, $direccion)
                ->orderByDesc('prestamo.idPrestamo')
                ->paginate($request->integer('porPagina', 10))
        );
    }

    private function orden(Request $request, array $permitidas, string $porDefecto, string $dirDefecto): array
    {
        $clave = array_key_exists($request->orden, $permitidas) ? $request->orden : $porDefecto;
        $dir   = in_array(strtolower((string) $request->dir), ['asc', 'desc'], true) ? strtolower($request->dir) : $dirDefecto;

        return [$permitidas[$clave], $dir];
    }
}
