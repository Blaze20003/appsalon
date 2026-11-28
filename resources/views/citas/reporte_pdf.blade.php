<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte AppSalon ({{ $fechaInicio }} a {{ $fechaFin }})</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #1f2937;
            margin: 28px;
            font-size: 13px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #111827;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        h1 { margin: 0 0 4px 0; font-size: 20px; }
        .meta { color: #4b5563; font-size: 12px; }
        .resumen {
            display: flex;
            gap: 20px;
            background: #f3f4f6;
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 18px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 8px 10px;
            text-align: left;
        }
        th { background: #111827; color: #ffffff; font-size: 12px; }
        .acciones { margin-bottom: 14px; }
        .btn {
            background: #111827;
            color: #fff;
            border: none;
            padding: 8px 14px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
        }
        @media print {
            .no-print { display: none !important; }
            body { margin: 12px; }
        }
    </style>
</head>
<body>
    <div class="acciones no-print">
        <button onclick="window.print()" class="btn">Guardar / Imprimir PDF</button>
        <a href="{{ route('citas.admin') }}" class="btn" style="background:#6b7280;">Volver al Panel</a>
    </div>

    <div class="header">
        <div>
            <h1>Reporte de Citas e Ingresos — AppSalon</h1>
            <div class="meta">
                Período: <strong>{{ $fechaInicio }}</strong> al <strong>{{ $fechaFin }}</strong>
                | Servicio: <strong>{{ $servicioSeleccionado->nombre ?? 'Todos los servicios' }}</strong>
            </div>
        </div>
        <div class="meta" style="text-align:right;">
            Generado: {{ date('Y-m-d H:i') }}
        </div>
    </div>

    <div class="resumen">
        <div><strong>Total de citas:</strong> {{ $citas->count() }}</div>
        <div><strong>Ingresos válidos:</strong> $ {{ number_format($totalIngresos, 0, ',', '.') }} COP</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Fecha</th>
                <th>Hora</th>
                <th>Cliente</th>
                <th>Servicios</th>
                <th>Estado</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($citas as $cita)
                <tr>
                    <td>{{ $cita->id }}</td>
                    <td>{{ $cita->fecha }}</td>
                    <td>{{ $cita->hora }}</td>
                    <td>{{ $cita->usuario->nombre ?? 'Cliente' }} {{ $cita->usuario->apellido ?? '' }}</td>
                    <td>
                        @if($cita->relationLoaded('servicios') && $cita->servicios->isNotEmpty())
                            {{ $cita->servicios->pluck('nombre')->join(', ') }}
                        @else
                            General
                        @endif
                    </td>
                    <td>{{ $cita->estado ?? 'Pendiente' }}</td>
                    <td>$ {{ number_format($cita->total ?? 0, 0, ',', '.') }} COP</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align:center; color:#6b7280;">No hay citas en el rango seleccionado.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 250);
        });
    </script>
</body>
</html>