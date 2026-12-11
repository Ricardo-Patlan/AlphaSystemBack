<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Alpha System {{ $anio }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #3b2f1e; }
        h1 { font-size: 20px; margin: 0; color: #725b3a; }
        h2 { font-size: 14px; margin: 22px 0 6px; color: #725b3a; border-bottom: 1px solid #e5d9c5; padding-bottom: 3px; }
        .sub { color: #8a7a62; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 5px 7px; border-bottom: 1px solid #eee3d1; text-align: left; }
        th { background: #f6efe3; }
        td.num, th.num { text-align: right; }
        .tarjetas td { border: 1px solid #e5d9c5; text-align: center; width: 20%; }
        .tarjetas .valor { font-size: 16px; font-weight: bold; display: block; }
        .barra { background: #e08a4a; height: 9px; }
        .vacio { color: #8a7a62; font-style: italic; }
    </style>
</head>
<body>
    <h1>Alpha System · Dashboard de estadísticas</h1>
    <div class="sub">Año {{ $anio }} — generado el {{ $generado->format('d/m/Y H:i') }}</div>

    <h2>Resumen</h2>
    <table class="tarjetas">
        <tr>
            <td><span class="valor">{{ $d['resumen']['prestamosAnio'] }}</span>Préstamos en {{ $anio }}</td>
            <td><span class="valor">{{ $d['resumen']['prestamosActivos'] }}</span>Préstamos activos</td>
            <td><span class="valor">${{ number_format($d['resumen']['multasPendientes'], 2) }}</span>Multas pendientes</td>
            <td><span class="valor">${{ number_format($d['resumen']['multasCobradas'], 2) }}</span>Multas cobradas</td>
            <td><span class="valor">{{ $d['resumen']['reservasActivas'] }}</span>Reservas activas</td>
        </tr>
    </table>

    @php $max = max(1, collect($d['prestamosPorMes'])->max('total')); @endphp
    <h2>Préstamos por mes</h2>
    <table>
        <tr><th style="width:18%">Mes</th><th></th><th class="num" style="width:12%">Préstamos</th></tr>
        @foreach ($d['prestamosPorMes'] as $m)
            <tr>
                <td>{{ $m['mes'] }}</td>
                <td><div class="barra" style="width: {{ round($m['total'] / $max * 100) }}%"></div></td>
                <td class="num">{{ $m['total'] }}</td>
            </tr>
        @endforeach
    </table>

    <h2>Libros más prestados</h2>
    @if (count($d['librosMasPrestados']))
        <table>
            <tr><th>#</th><th>Título</th><th>Autor</th><th class="num">Veces prestado</th></tr>
            @foreach ($d['librosMasPrestados'] as $i => $l)
                <tr><td>{{ $i + 1 }}</td><td>{{ $l->titulo }}</td><td>{{ $l->autor }}</td><td class="num">{{ $l->total }}</td></tr>
            @endforeach
        </table>
    @else
        <p class="vacio">Aún no hay préstamos registrados.</p>
    @endif

    <h2>Usuarios con más multas</h2>
    @if (count($d['usuariosConMasMultas']))
        <table>
            <tr><th>#</th><th>Usuario</th><th>Correo</th><th class="num">Multas</th><th class="num">Monto total</th><th class="num">Pendiente</th></tr>
            @foreach ($d['usuariosConMasMultas'] as $i => $u)
                <tr>
                    <td>{{ $i + 1 }}</td><td>{{ $u->nombre }}</td><td>{{ $u->correoUsr }}</td>
                    <td class="num">{{ $u->numMultas }}</td>
                    <td class="num">${{ number_format($u->montoTotal, 2) }}</td>
                    <td class="num">${{ number_format($u->montoPendiente, 2) }}</td>
                </tr>
            @endforeach
        </table>
    @else
        <p class="vacio">Ningún usuario tiene multas.</p>
    @endif
</body>
</html>
