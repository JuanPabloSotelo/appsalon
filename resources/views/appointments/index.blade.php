@extends('layouts.app')

@section('title', 'Mis citas')

@section('content')
<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <h1 class="h3 fw-bold mb-0"><i class="bi bi-calendar-check text-salon"></i> Mis citas</h1>
        <a href="{{ route('citas.create') }}" class="btn btn-salon"><i class="bi bi-plus-lg"></i> Reservar nueva cita</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Fecha</th><th>Hora</th><th>Servicios</th><th class="text-end">Total</th>
                        <th class="text-center">Estado</th><th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($citas as $cita)
                        @php
                            $colores = ['pendiente' => 'secondary', 'confirmada' => 'primary', 'completada' => 'success', 'cancelada' => 'danger'];
                            $sePuedeEditar = in_array($cita->estado, ['pendiente', 'confirmada'])
                                && \Illuminate\Support\Carbon::parse($cita->fecha->toDateString() . ' ' . $cita->hora)->isFuture();
                        @endphp
                        <tr>
                            <td>{{ $cita->fecha->translatedFormat('d M Y') }}</td>
                            <td>{{ substr($cita->hora, 0, 5) }}</td>
                            <td>{{ $cita->servicios->pluck('nombre')->join(', ') }}</td>
                            <td class="text-end">${{ number_format($cita->total, 0, ',', '.') }}</td>
                            <td class="text-center">
                                <span class="badge bg-{{ $colores[$cita->estado] ?? 'secondary' }}">{{ ucfirst($cita->estado) }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                @if ($sePuedeEditar)
                                    <a href="{{ route('citas.edit', $cita) }}" class="btn btn-sm btn-outline-primary" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="{{ route('citas.cancelar', $cita) }}" class="d-inline"
                                          onsubmit="return confirm('¿Seguro que deseas cancelar esta cita?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Cancelar">
                                            <i class="bi bi-x-circle"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Aún no tienes citas reservadas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $citas->links() }}</div>
</div>
@endsection