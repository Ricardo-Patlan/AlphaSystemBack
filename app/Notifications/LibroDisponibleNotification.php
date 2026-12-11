<?php

namespace App\Notifications;

use App\Models\Reserva;
use Illuminate\Notifications\Notification;

class LibroDisponibleNotification extends Notification
{
    public function __construct(private Reserva $reserva)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $libro = $this->reserva->libro;

        return [
            'tipo'      => 'libro_disponible',
            'idReserva' => $this->reserva->idReserva,
            'isbn'      => $libro?->isbn,
            'titulo'    => $libro?->titulo,
            'mensaje'   => "¡El libro \"{$libro?->titulo}\" que apartaste ya está disponible! Acude a la biblioteca para solicitar tu préstamo.",
        ];
    }
}
