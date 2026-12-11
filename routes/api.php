<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
    AuthController,
    PaisController,
    EstadoController,
    MunicipioController,
    CiudadController,
    TipoUsuarioController,
    EstadoUsuarioController,
    UsuarioController,
    EstadoLibroController,
    GeneroController,
    LibroController,
    PrestamoController,
     //agregue  
    ReservaController,
    NotificacionController,
    DashboardController,
    BusquedaController,
    GeminiController
};
use App\Http\Controllers\api\SinopsisController;
use App\Http\Controllers\Api\LibroInfoController;
use App\Http\Controllers\api\LibroRecomendacionController;
use App\Http\Controllers\Api\BibliotecaController;
use App\Http\Middleware\EnsureRecoClientId;
use Illuminate\Http\Request;

// Públicas (sin sesión)
Route::post('/login', [AuthController::class, 'login']);

Route::get('/libros', [LibroController::class, 'index']);
Route::get('/libros/titulos', [LibroController::class, 'indexTitles']);
Route::get('/libros/{isbn}', [LibroController::class, 'show']);
Route::get('/generos', [GeneroController::class, 'index']);
Route::get('/generos/{id}', [GeneroController::class, 'show']);
Route::get('/estados-libro', [EstadoLibroController::class, 'index']);
Route::get('/libro/info', [LibroInfoController::class, 'obtenerInfo']);
Route::get('/libro/info-completo', [LibroInfoController::class, 'infoCompleto']);
Route::post('/gemini-sinopsis', [GeminiController::class, 'generarSinopsis']);
Route::post('/generar-sinopsis', [SinopsisController::class, 'generar']);

Route::get('/bibliotecas', [BibliotecaController::class, 'index']);
Route::get('/bibliotecas/{id}', [BibliotecaController::class, 'show'])->whereNumber('id');
Route::get('/bibliotecas/slug/{slug}', [BibliotecaController::class, 'showBySlug']);

// Usa la cookie reco_id para identificar visitantes sin sesión
Route::middleware([EnsureRecoClientId::class])->group(function () {
    Route::post('/libros/recomendar', [LibroRecomendacionController::class, 'recomendar']);
    Route::post('/libros/by-isbns', [LibroRecomendacionController::class, 'byIsbns']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/libros/recomendar/historial', [LibroRecomendacionController::class, 'historial']);
        Route::delete('/libros/recomendar/historial', [LibroRecomendacionController::class, 'limpiarHistorial']);
    });
});

// Cualquier rol con sesión
Route::middleware(['auth:sanctum', 'role:bibliotecario,usuario,lector'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', fn (Request $request) => response()->json(['estatus' => 1, 'data' => $request->user()]));

    Route::get('/usuarios/{id}', [UsuarioController::class, 'show'])->whereNumber('id');

    // El bibliotecario ve todos; los demás solo los suyos (Gate ver-prestamo)
    Route::get('/prestamos', [PrestamoController::class, 'index']);
    Route::get('/prestamos/{id}', [PrestamoController::class, 'show'])->whereNumber('id');

    Route::get('/busqueda/libros', [BusquedaController::class, 'libros']);
    Route::get('/busqueda/prestamos', [BusquedaController::class, 'prestamos']);

    Route::get('/notificaciones', [NotificacionController::class, 'index']);
    Route::put('/notificaciones/leidas', [NotificacionController::class, 'marcarTodasLeidas']);
    Route::put('/notificaciones/{id}/leida', [NotificacionController::class, 'marcarLeida']);
});

// Solo rol usuario
Route::middleware(['auth:sanctum', 'role:usuario'])->group(function () {
    Route::post('/reservas', [ReservaController::class, 'store']);
    Route::get('/reservas/mias', [ReservaController::class, 'mias']);
});

// Solo el dueño de la reserva o el bibliotecario (Gate cancelar-reserva)
Route::middleware(['auth:sanctum', 'role:bibliotecario,usuario'])
    ->put('/reservas/{id}/cancelar', [ReservaController::class, 'cancelar'])->whereNumber('id');

// Solo rol bibliotecario
Route::middleware(['auth:sanctum', 'role:bibliotecario'])->group(function () {

    Route::get('/dashboard/estadisticas', [DashboardController::class, 'estadisticas']);
    Route::get('/dashboard/exportar', [DashboardController::class, 'exportar']);

    Route::get('/reservas', [ReservaController::class, 'index']);

    Route::get('/usuarios', [UsuarioController::class, 'index']);
    Route::get('/usuarios/nombres', [UsuarioController::class, 'indexNames']);
    Route::get('/usuarios/correo/{correo}', [UsuarioController::class, 'getByCorreo']);
    Route::post('/usuarios', [UsuarioController::class, 'store']);
    Route::put('/usuarios/{id}', [UsuarioController::class, 'update']);
    Route::delete('/usuarios', [UsuarioController::class, 'destroy']);
    Route::put('/usuario/{id}/reactivar', [AuthController::class, 'reactivarCuenta'])->whereNumber('id');

    Route::put('/libros/restaurar', [LibroController::class, 'restaurarLibro']);
    Route::put('/libros/eliminar-virtual', [LibroController::class, 'eliminarVirtualmente']);
    Route::post('/libros', [LibroController::class, 'store']);
    Route::put('/libros/{isbn}', [LibroController::class, 'update']);
    Route::delete('/libros', [LibroController::class, 'destroy']);

    Route::get('/prestamos/metrics', [PrestamoController::class, 'metrics']);
    Route::post('/prestamos', [PrestamoController::class, 'store']);
    Route::put('/prestamos', [PrestamoController::class, 'update']);
    Route::delete('/prestamos', [PrestamoController::class, 'destroy']);
    Route::put('/prestamo/devolver/{id}', [PrestamoController::class, 'marcarDevuelto']);
    Route::put('/prestamo/{id}/pagar-multa', [PrestamoController::class, 'pagarMulta']);

    Route::post('/generos', [GeneroController::class, 'store']);
    Route::put('/generos/{id}', [GeneroController::class, 'update']);
    Route::delete('/generos/{id}', [GeneroController::class, 'destroy']);

    Route::post('/estados-libro', [EstadoLibroController::class, 'store']);
    Route::put('/estados-libro/{id}', [EstadoLibroController::class, 'update']);
    Route::delete('/estados-libro/{id}', [EstadoLibroController::class, 'destroy']);

    Route::get('/estados-usuario', [EstadoUsuarioController::class, 'index']);
    Route::post('/estados-usuario', [EstadoUsuarioController::class, 'store']);
    Route::put('/estados-usuario/{id}', [EstadoUsuarioController::class, 'update']);
    Route::delete('/estados-usuario/{id}', [EstadoUsuarioController::class, 'destroy']);

    Route::get('/tipos-usuario', [TipoUsuarioController::class, 'index']);
    Route::post('/tipos-usuario', [TipoUsuarioController::class, 'store']);
    Route::put('/tipos-usuario/{id}', [TipoUsuarioController::class, 'update']);
    Route::delete('/tipos-usuario/{id}', [TipoUsuarioController::class, 'destroy']);

    Route::get('/paises', [PaisController::class, 'index']);
    Route::get('/paises/{id}', [PaisController::class, 'show']);
    Route::post('/paises', [PaisController::class, 'store']);
    Route::put('/paises/{id}', [PaisController::class, 'update']);
    Route::delete('/paises/{id}', [PaisController::class, 'destroy']);

    Route::get('/estados', [EstadoController::class, 'index']);
    Route::get('/estados/{id}', [EstadoController::class, 'show']);
    Route::post('/estados', [EstadoController::class, 'store']);
    Route::put('/estados/{id}', [EstadoController::class, 'update']);
    Route::delete('/estados/{id}', [EstadoController::class, 'destroy']);

    Route::get('/municipios', [MunicipioController::class, 'index']);
    Route::get('/municipios/{id}', [MunicipioController::class, 'show']);
    Route::post('/municipios', [MunicipioController::class, 'store']);
    Route::put('/municipios/{id}', [MunicipioController::class, 'update']);
    Route::delete('/municipios/{id}', [MunicipioController::class, 'destroy']);

    Route::get('/ciudades', [CiudadController::class, 'index']);
    Route::get('/ciudades/{id}', [CiudadController::class, 'show']);
    Route::post('/ciudades', [CiudadController::class, 'store']);
    Route::put('/ciudades/{id}', [CiudadController::class, 'update']);
    Route::delete('/ciudades/{id}', [CiudadController::class, 'destroy']);

    Route::post('/bibliotecas', [BibliotecaController::class, 'store']);
    Route::put('/bibliotecas/{id}', [BibliotecaController::class, 'update'])->whereNumber('id');
    Route::delete('/bibliotecas/{id}', [BibliotecaController::class, 'destroy'])->whereNumber('id');
    Route::put('/bibliotecas/{id}/tema', [BibliotecaController::class, 'updateTema'])->whereNumber('id');
    Route::post('/bibliotecas/{id}/logo', [BibliotecaController::class, 'uploadLogo'])->whereNumber('id');
    Route::post('/bibliotecas/{id}/icon', [BibliotecaController::class, 'uploadIcon'])->whereNumber('id');
});
