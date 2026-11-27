@extends('layouts.app')

@section('title', 'Reservar cita')

@section('content')
<div class="container py-4">
    <h1 class="h3 fw-bold mb-1"><i class="bi bi-calendar-plus text-salon"></i> Reservar una cita</h1>
    <p class="text-muted">Haz clic en un horario libre del calendario para elegir tus servicios.</p>

    <div class="card border-0 shadow-sm p-3">
        <div id="calendario"></div>
    </div>
</div>

{{-- Modal: elegir servicios y confirmar --}}
<div class="modal fade" id="modalReserva" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('citas.store') }}">
                @csrf
                <input type="hidden" name="fecha" id="modal-fecha">
                <input type="hidden" name="hora" id="modal-hora">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmar cita</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3"><strong>Fecha y hora:</strong> <span id="modal-resumen-fecha"></span></p>
                    <label class="form-label fw-semibold">Elige uno o varios servicios *</label>
                    @foreach ($servicios as $servicio)
                        <div class="form-check">
                            <input class="form-check-input servicio-checkbox" type="checkbox" name="servicios[]"
                                   value="{{ $servicio->id }}" id="servicio{{ $servicio->id }}"
                                   data-duracion="{{ $servicio->duracion }}" data-precio="{{ $servicio->precio }}">
                            <label class="form-check-label d-flex justify-content-between" for="servicio{{ $servicio->id }}">
                                <span>{{ $servicio->nombre }} <small class="text-muted">({{ $servicio->duracion }} min)</small></span>
                                <span>${{ number_format($servicio->precio, 0, ',', '.') }}</span>
                            </label>
                        </div>
                    @endforeach
                    <div class="alert alert-light border mt-3 mb-0 small">
                        Duración total: <strong id="resumen-duracion">0</strong> min &middot;
                        Total: <strong id="resumen-total">$0</strong>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-salon">Confirmar reserva</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const diasCerrados = @json(config('salon.dias_cerrados'));
    const modalEl = document.getElementById('modalReserva');
    const modal = new bootstrap.Modal(modalEl);

    const calendar = new FullCalendar.Calendar(document.getElementById('calendario'), {
        initialView: 'timeGridWeek',
        locale: 'es',
        height: 650,
        nowIndicator: true,
        slotMinTime: '{{ config('salon.hora_apertura') }}:00',
        slotMaxTime: '{{ config('salon.hora_cierre') }}:00',
        hiddenDays: diasCerrados,
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'timeGridWeek,timeGridDay' },
        businessHours: {
            daysOfWeek: [0, 1, 2, 3, 4, 5, 6].filter(d => !diasCerrados.includes(d)),
            startTime: '{{ config('salon.hora_apertura') }}',
            endTime: '{{ config('salon.hora_cierre') }}',
        },
        events: '{{ route('citas.disponibilidad') }}',

        dateClick: function (info) {
            if (info.date < new Date()) {
                alert('No puedes reservar en el pasado.');
                return;
            }

            const choque = calendar.getEvents().some(ev => info.date >= ev.start && info.date < ev.end);
            if (choque) {
                alert('Ese horario ya está ocupado.');
                return;
            }

            document.getElementById('modal-fecha').value = info.dateStr.substring(0, 10);
            document.getElementById('modal-hora').value = info.date.toTimeString().substring(0, 5);
            document.getElementById('modal-resumen-fecha').textContent =
                info.dateStr.substring(0, 10) + ' ' + info.date.toTimeString().substring(0, 5);

            document.querySelectorAll('.servicio-checkbox').forEach(cb => (cb.checked = false));
            actualizarResumen();
            modal.show();
        },
    });

    calendar.render();

    function actualizarResumen() {
        let duracion = 0;
        let total = 0;
        document.querySelectorAll('.servicio-checkbox:checked').forEach(cb => {
            duracion += parseInt(cb.dataset.duracion, 10);
            total += parseFloat(cb.dataset.precio);
        });
        document.getElementById('resumen-duracion').textContent = duracion;
        document.getElementById('resumen-total').textContent = '$' + total.toLocaleString('es-CO');
    }

    document.querySelectorAll('.servicio-checkbox').forEach(cb => cb.addEventListener('change', actualizarResumen));
});
</script>
@endpush