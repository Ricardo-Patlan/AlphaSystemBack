<?php

namespace App\Http\Controllers;

use App\Models\Prestamo;
use App\Models\Reserva;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const MESES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
        'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    public function estadisticas(Request $request)
    {
        return response()->json(['estatus' => 1, 'data' => $this->calcular($this->anio($request))]);
    }

    public function exportar(Request $request)
    {
        $request->validate(['formato' => 'nullable|in:pdf,excel']);

        $anio  = $this->anio($request);
        $datos = $this->calcular($anio);

        if ($request->input('formato', 'pdf') === 'excel') {
            return $this->exportarExcel($datos, $anio);
        }

        return Pdf::loadView('reportes.dashboard', ['d' => $datos, 'anio' => $anio, 'generado' => now()])
            ->setPaper('letter')
            ->download("dashboard-alpha-system-{$anio}.pdf");
    }

    private function anio(Request $request): int
    {
        $request->validate(['anio' => 'nullable|integer|min:2000|max:2100']);
        return $request->integer('anio', (int) now()->year);
    }

    private function calcular(int $anio): array
    {
        $porMes = Prestamo::query()
            ->selectRaw('MONTH(fechaPrestamo) as mes, COUNT(*) as total')
            ->whereYear('fechaPrestamo', $anio)
            ->groupBy('mes')
            ->pluck('total', 'mes');

        $prestamosPorMes = collect(range(1, 12))->map(fn ($m) => [
            'mes'   => self::MESES[$m - 1],
            'total' => (int) ($porMes[$m] ?? 0),
        ]);

        $librosMasPrestados = DB::table('prestamo')
            ->join('libro', 'libro.isbn', '=', 'prestamo.idLibro')
            ->select('libro.isbn', 'libro.titulo', 'libro.autor', DB::raw('COUNT(*) as total'))
            ->groupBy('libro.isbn', 'libro.titulo', 'libro.autor')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $usuariosConMasMultas = DB::table('prestamo')
            ->join('usuario', 'usuario.idUsr', '=', 'prestamo.idUsuario')
            ->select(
                'usuario.idUsr',
                DB::raw("CONCAT(usuario.nombreUsr, ' ', usuario.apellidoP) as nombre"),
                'usuario.correoUsr',
                DB::raw('SUM(CASE WHEN COALESCE(prestamo.multa,0) + prestamo.multaPagada > 0 THEN 1 ELSE 0 END) as numMultas'),
                DB::raw('SUM(COALESCE(prestamo.multa,0) + prestamo.multaPagada) as montoTotal'),
                DB::raw('SUM(COALESCE(prestamo.multa,0)) as montoPendiente')
            )
            ->groupBy('usuario.idUsr', 'usuario.nombreUsr', 'usuario.apellidoP', 'usuario.correoUsr')
            ->havingRaw('montoTotal > 0')
            ->orderByDesc('montoTotal')
            ->limit(5)
            ->get();

        $resumen = [
            'prestamosAnio'     => (int) $prestamosPorMes->sum('total'),
            'prestamosActivos'  => Prestamo::where('devuelto', false)->count(),
            'multasPendientes'  => (float) Prestamo::sum('multa'),
            'multasCobradas'    => (float) Prestamo::sum('multaPagada'),
            'reservasActivas'   => Reserva::activas()->count(),
        ];

        return [
            'anio'                 => $anio,
            'resumen'              => $resumen,
            'prestamosPorMes'      => $prestamosPorMes->values(),
            'librosMasPrestados'   => $librosMasPrestados,
            'usuariosConMasMultas' => $usuariosConMasMultas,
        ];
    }

    private function exportarExcel(array $d, int $anio)
    {
        $filas = [];
        $filas[] = ["Dashboard Alpha System - {$anio}"];
        $filas[] = [];
        $filas[] = ['RESUMEN'];
        $filas[] = ['Préstamos en el año', $d['resumen']['prestamosAnio']];
        $filas[] = ['Préstamos activos', $d['resumen']['prestamosActivos']];
        $filas[] = ['Multas pendientes ($)', $d['resumen']['multasPendientes']];
        $filas[] = ['Multas cobradas ($)', $d['resumen']['multasCobradas']];
        $filas[] = ['Reservas activas', $d['resumen']['reservasActivas']];
        $filas[] = [];
        $filas[] = ['PRÉSTAMOS POR MES'];
        $filas[] = ['Mes', 'Préstamos'];
        foreach ($d['prestamosPorMes'] as $m) {
            $filas[] = [$m['mes'], $m['total']];
        }
        $filas[] = [];
        $filas[] = ['LIBROS MÁS PRESTADOS'];
        $filas[] = ['ISBN', 'Título', 'Autor', 'Veces prestado'];
        foreach ($d['librosMasPrestados'] as $l) {
            $filas[] = [$l->isbn, $l->titulo, $l->autor, $l->total];
        }
        $filas[] = [];
        $filas[] = ['USUARIOS CON MÁS MULTAS'];
        $filas[] = ['Usuario', 'Correo', 'Núm. multas', 'Monto total ($)', 'Pendiente ($)'];
        foreach ($d['usuariosConMasMultas'] as $u) {
            $filas[] = [$u->nombre, $u->correoUsr, $u->numMultas, $u->montoTotal, $u->montoPendiente];
        }

        return response()->streamDownload(function () use ($filas) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            foreach ($filas as $fila) {
                fputcsv($salida, $fila);
            }
            fclose($salida);
        }, "dashboard-alpha-system-{$anio}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
