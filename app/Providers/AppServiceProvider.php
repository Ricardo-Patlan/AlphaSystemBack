<?php

namespace App\Providers;

use App\Models\Prestamo;
use App\Models\Reserva;
use App\Models\Usuario;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $this->registrarGates();
    }

    private function registrarGates(): void
    {
        Gate::define('gestionar-biblioteca', fn (Usuario $u) =>
            $u->tieneRol('bibliotecario'));

        Gate::define('reservar-libros', fn (Usuario $u) =>
            $u->tieneRol('usuario'));

        Gate::define('ver-prestamo', fn (Usuario $u, Prestamo $p) =>
            $u->tieneRol('bibliotecario') || (int) $p->idUsuario === (int) $u->idUsr);

        Gate::define('cancelar-reserva', fn (Usuario $u, Reserva $r) =>
            $u->tieneRol('bibliotecario') || (int) $r->idUsuario === (int) $u->idUsr);

        Gate::define('ver-usuario', fn (Usuario $u, Usuario $otro) =>
            $u->tieneRol('bibliotecario') || (int) $otro->idUsr === (int) $u->idUsr);
    }
}
