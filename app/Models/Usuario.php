<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;

class Usuario extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROL_BIBLIOTECARIO = 1;
    public const ROL_USUARIO       = 2;
    public const ROL_LECTOR        = 3;

    public const ROLES = [
        'bibliotecario' => self::ROL_BIBLIOTECARIO,
        'usuario'       => self::ROL_USUARIO,
        'lector'        => self::ROL_LECTOR,
    ];

    public function getRolAttribute(): ?string
    {
        $nombre = array_search((int) $this->idTipoUsr, self::ROLES, true);
        return $nombre === false ? null : $nombre;
    }

    public function tieneRol(string ...$roles): bool
    {
        return in_array($this->rol, $roles, true);
    }

    public function reservas()
    {
        return $this->hasMany(Reserva::class, 'idUsuario', 'idUsr');
    }

    protected $table = 'usuario';
    protected $primaryKey = 'idUsr';

    protected $fillable = [
        'nombreUsr',
        'apellidoP',
        'apellidoM',
        'fotoUsr',
        'calle',
        'colonia',
        'idCiudad',
        'telefonoUsr',
        'correoUsr',
        'contrasena',
        'idTipoUsr',
        'idEstadoUsr',
        'intentos_fallidos',
    ];

    protected $hidden = [
        'contrasena'
    ];

    protected $casts = [
        'intentos_fallidos' => 'integer',
    ];

    protected $appends = ['fotoUrl', 'rol'];

    public function ciudad()
    {
        return $this->belongsTo(Ciudad::class, 'idCiudad');
    }

    public function tipoUsuario()
    {
        return $this->belongsTo(TipoUsuario::class, 'idTipoUsr');
    }

    public function estadoUsuario()
    {
        return $this->belongsTo(EstadoUsuario::class, 'idEstadoUsr');
    }

    public function prestamos()
    {
        return $this->hasMany(Prestamo::class, 'idUsuario');
    }

    public function getFotoUrlAttribute()
    {
        if (empty($this->fotoUsr)) {
            return null;
        }
        return Storage::disk('public')->url($this->fotoUsr);
    }

    public function getAuthPassword()
    {
        return $this->contrasena;
    }

    public function setContrasenaAttribute($value)
    {
        if (is_null($value) || $value === '') {
            $this->attributes['contrasena'] = $value;
            return;
        }

        $this->attributes['contrasena'] = Hash::needsRehash($value)
            ? Hash::make($value)
            : $value;
    }
}
