<?php

namespace App\Http\Controllers;

use App\Models\EstadoLibro;
use App\Models\Libro;
use App\Models\Prestamo;
use App\Models\Reserva;
use App\Notifications\LibroDisponibleNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReservaController extends Controller
{
    public function index(Request $request)
    {
        $reservas = Reserva::with([
                'usuario:idUsr,nombreUsr,apellidoP,correoUsr',
                'libro:isbn,titulo,autor,cantidad',
            ])
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['estatus' => 1, 'data' => $reservas]);
    }

    public function mias(Request $request)
    {
        $reservas = Reserva::with('libro:isbn,titulo,autor,cantidad,fotoUsr')
            ->where('idUsuario', $request->user()->idUsr)
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['estatus' => 1, 'data' => $reservas]);
    }

    public function store(Request $request)
    {
        Gate::authorize('reservar-libros');

        $request->validate(['isbn' => 'required|exists:libro,isbn']);

        $usuario = $request->user();
        $libro   = Libro::findOrFail($request->isbn);

        if (self::libroDisponible($libro)) {
            return response()->json([
                'estatus' => 0,
                'mensaje' => 'El libro está disponible, no es necesario apartarlo. Solicítalo en la biblioteca.',
            ], 422);
        }

        $yaReservado = Reserva::activas()
            ->where('idUsuario', $usuario->idUsr)
            ->where('idLibro', $libro->isbn)
            ->exists();

        if ($yaReservado) {
            return response()->json(['estatus' => 0, 'mensaje' => 'Ya tienes apartado este libro.'], 422);
        }

        $reserva = Reserva::create([
            'idUsuario' => $usuario->idUsr,
            'idLibro'   => $libro->isbn,
            'estado'    => Reserva::PENDIENTE,
        ]);

        $lugar = Reserva::where('idLibro', $libro->isbn)
            ->where('estado', Reserva::PENDIENTE)
            ->where('idReserva', '<=', $reserva->idReserva)
            ->count();

        return response()->json([
            'estatus' => 1,
            'mensaje' => "Libro apartado. Eres el número {$lugar} en la lista de espera; te avisaremos cuando se devuelva.",
            'data'    => $reserva,
        ], 201);
    }

    public function cancelar(Request $request, int $id)
    {
        $reserva = Reserva::findOrFail($id);
        Gate::authorize('cancelar-reserva', $reserva);

        if (!in_array($reserva->estado, [Reserva::PENDIENTE, Reserva::NOTIFICADA], true)) {
            return response()->json(['estatus' => 0, 'mensaje' => 'La reserva ya no está activa.'], 422);
        }

        $reserva->update(['estado' => Reserva::CANCELADA]);

        return response()->json(['estatus' => 1, 'mensaje' => 'Reserva cancelada']);
    }

    public static function libroDisponible(Libro $libro): bool
    {
        $idDisponible = EstadoLibro::where('estadoLibro', 'Disponible')->value('idEstadoU');
        return $libro->cantidad > 0 && (int) $libro->idEstadoLibro === (int) $idDisponible;
    }

    public static function notificarSiguiente(string $isbn): void
    {
        $reserva = Reserva::with(['usuario', 'libro'])
            ->where('idLibro', $isbn)
            ->where('estado', Reserva::PENDIENTE)
            ->orderBy('created_at')
            ->orderBy('idReserva')
            ->first();

        if (!$reserva || !$reserva->usuario) {
            return;
        }

        $reserva->update(['estado' => Reserva::NOTIFICADA, 'fechaNotificacion' => now()]);
        $reserva->usuario->notify(new LibroDisponibleNotification($reserva));
    }

    public static function marcarAtendida(Prestamo $prestamo): void
    {
        Reserva::activas()
            ->where('idUsuario', $prestamo->idUsuario)
            ->where('idLibro', $prestamo->idLibro)
            ->update(['estado' => Reserva::ATENDIDA]);
    }
}
