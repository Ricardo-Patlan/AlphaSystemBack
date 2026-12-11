<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reserva extends Model
{
    protected $table = 'reserva';
    protected $primaryKey = 'idReserva';

    public const PENDIENTE  = 'pendiente';
    public const NOTIFICADA = 'notificada';
    public const ATENDIDA   = 'atendida';
    public const CANCELADA  = 'cancelada';

    protected $fillable = ['idUsuario', 'idLibro', 'estado', 'fechaNotificacion'];

    protected $casts = [
        'fechaNotificacion' => 'datetime',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'idUsuario', 'idUsr');
    }

    public function libro()
    {
        return $this->belongsTo(Libro::class, 'idLibro', 'isbn');
    }

    public function scopeActivas($query)
    {
        return $query->whereIn('estado', [self::PENDIENTE, self::NOTIFICADA]);
    }
}
