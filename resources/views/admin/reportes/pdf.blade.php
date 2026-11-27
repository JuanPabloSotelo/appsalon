<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #333; }
        h1 { font-size: 18px; margin-bottom: 0; }
        .subtitulo { color: #666; margin-top: 4px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        th { background-color: #8e3b75; color: #fff; }
        .resumen span { display: inline-block; margin-right: 20px; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <h1>AppSalon — Reporte de citas e ingresos</h1>
    <p class="subtitulo">Período: {{ \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') }}</p>

    <div class="resumen">
        <span><strong>Total de citas:</strong> {{ $totalCitas }}</span>
        <span><strong>Ingresos (confirmadas/completadas):</strong> ${{ number_format($totalIngresos, 0, ',', '.') }}</span>
    </div>

    <table>
        <thead>
            <tr>
                <th>Fecha</th><th>Hora</th><th>Cliente</th><th>Servicios</th><th>Estado</th><th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($citas as $cita)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($cita->fecha)->format('d/m/Y') }}</td>
                    <td>{{ substr($cita->hora, 0, 5) }}</td>
                    <td>{{ $cita->usuario?->nombreCompleto() ?? 'Cliente eliminado' }}</td>
                    <td>{{ $cita->servicios->pluck('nombre')->join(', ') }}</td>
                    <td>{{ ucfirst($cita->estado) }}</td>
                    <td class="text-right">${{ number_format($cita->total, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6">No hay citas en este período.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>