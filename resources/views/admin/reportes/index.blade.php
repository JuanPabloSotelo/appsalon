@extends('layouts.app')

@section('title', 'Reporte de citas e ingresos')

@section('content')
<div class="container py-4">
    <h1 class="h3 fw-bold mb-4"><i class="bi bi-bar-chart text-salon"></i> Reporte de citas e ingresos</h1>

    <form method="GET" class="row g-2 mb-4 align-items-end">
        <div class="col-auto">
            <label class="form-label small mb-0">Desde</label>
            <input type="date" name="fecha_inicio" value="{{ $fechaInicio }}" class="form-control">
        </div>
        <div class="col-auto">
            <label class="form-label small mb-0">Hasta</label>
            <input type="date" name="fecha_fin" value="{{ $fechaFin }}" class="form-control">
        </div>
        <div class="col-auto">
            <button class="btn btn-dark" type="submit"><i class="bi bi-filter"></i> Filtrar</button>
        </div>
        <div class="col-auto">
            <a href="{{ route('admin.reportes.csv', request()->only('fecha_inicio', 'fecha_fin')) }}" class="btn btn-outline-success">
                <i class="bi bi-filetype-csv"></i> Exportar CSV
            </a>
        </div>
        <div class="col-auto">
            <a href="{{ route('admin.reportes.pdf', request()->only('fecha_inicio', 'fecha_fin')) }}" class="btn btn-outline-danger">
                <i class="bi bi-filetype-pdf"></i> Exportar PDF
            </a>
        </div>
    </form>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total de citas</div>
                    <div class="h3 fw-bold mb-0">{{ $totalCitas }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Ingresos (confirmadas/completadas)</div>
                    <div class="h3 fw-bold mb-0 text-salon">${{ number_format($totalIngresos, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-2">Citas por estado</div>
                    <span class="badge bg-secondary me-1">Pendientes: {{ $porEstado['pendiente'] }}</span>
                    <span class="badge bg-primary me-1">Confirmadas: {{ $porEstado['confirmada'] }}</span>
                    <span class="badge bg-success me-1">Completadas: {{ $porEstado['completada'] }}</span>
                    <span class="badge bg-danger">Canceladas: {{ $porEstado['cancelada'] }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h6 fw-bold mb-3">Ingresos por día</h2>
            <canvas id="graficoIngresos" height="90"></canvas>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h2 class="h6 fw-bold mb-3">Detalle de citas en el período</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Fecha</th><th>Hora</th><th>Cliente</th><th>Servicios</th><th class="text-center">Estado</th><th class="text-end">Total</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($citas as $cita)
                            @php
                                $colores = ['pendiente' => 'secondary', 'confirmada' => 'primary', 'completada' => 'success', 'cancelada' => 'danger'];
                            @endphp
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($cita->fecha)->format('d/m/Y') }}</td>
                                <td>{{ substr($cita->hora, 0, 5) }}</td>
                                <td>{{ $cita->usuario?->nombreCompleto() ?? 'Cliente eliminado' }}</td>
                                <td>{{ $cita->servicios->pluck('nombre')->join(', ') }}</td>
                                <td class="text-center"><span class="badge bg-{{ $colores[$cita->estado] ?? 'secondary' }}">{{ ucfirst($cita->estado) }}</span></td>
                                <td class="text-end">${{ number_format($cita->total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">No hay citas en este período.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    new Chart(document.getElementById('graficoIngresos'), {
        type: 'bar',
        data: {
            labels: @json($labelsGrafico),
            datasets: [{
                label: 'Ingresos',
                data: @json($datosGrafico),
                backgroundColor: '#8e3b75',
            }],
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } },
        },
    });
</script>
@endpush