<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificacionController extends Controller
{
    public function index(Request $request)
    {
        $usuario = $request->user();

        return response()->json([
            'estatus'  => 1,
            'noLeidas' => $usuario->unreadNotifications()->count(),
            'data'     => $usuario->notifications()->latest()->take(50)->get()->map(fn ($n) => [
                'id'        => $n->id,
                'leida'     => $n->read_at !== null,
                'fecha'     => $n->created_at,
                ...$n->data,
            ]),
        ]);
    }

    public function marcarLeida(Request $request, string $id)
    {
        $notificacion = $request->user()->notifications()->findOrFail($id);
        $notificacion->markAsRead();

        return response()->json(['estatus' => 1, 'mensaje' => 'Notificación marcada como leída']);
    }

    public function marcarTodasLeidas(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['estatus' => 1, 'mensaje' => 'Notificaciones marcadas como leídas']);
    }
}
