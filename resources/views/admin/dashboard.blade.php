@extends('layouts.app')

@section('title', 'Panel de administración')

@section('content')
<div class="container py-4">
    <h1 class="h3 fw-bold mb-4"><i class="bi bi-speedometer2 text-salon"></i> Panel de administración</h1>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Citas de hoy</div>
                    <div class="h3 fw-bold mb-0">{{ $citasHoy->count() }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Ingresos del mes</div>
                    <div class="h3 fw-bold mb-0 text-salon">${{ number_format($ingresosMes, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Clientes registrados</div>
                    <div class="h3 fw-bold mb-0">{{ $totalClientes }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Citas pendientes</div>
                    <div class="h3 fw-bold mb-0">{{ $citasPendientes }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3">Citas de hoy</h2>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Hora</th><th>Cliente</th><th>Servicios</th><th class="text-center">Estado</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($citasHoy as $cita)
                                    @php
                                        $colores = ['pendiente' => 'secondary', 'confirmada' => 'primary', 'completada' => 'success'];
                                    @endphp
                                    <tr>
                                        <td>{{ substr($cita->hora, 0, 5) }}</td>
                                        <td>{{ $cita->usuario?->nombreCompleto() ?? 'Cliente eliminado' }}</td>
                                        <td>{{ $cita->servicios->pluck('nombre')->join(', ') }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-{{ $colores[$cita->estado] ?? 'secondary' }}">{{ ucfirst($cita->estado) }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-3">No hay citas para hoy.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-3">Citas de los últimos 7 días</h2>
                    <canvas id="graficoCitas" height="220"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    new Chart(document.getElementById('graficoCitas'), {
        type: 'bar',
        data: {
            labels: @json($labelsGrafico),
            datasets: [{
                label: 'Citas',
                data: @json($datosGrafico),
                backgroundColor: '#8e3b75',
            }],
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });
</script>
@endpush