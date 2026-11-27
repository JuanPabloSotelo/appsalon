@extends('layouts.app')

@section('title', 'Agenda')

@section('content')
<div class="container py-4">
    <h1 class="h3 fw-bold mb-3"><i class="bi bi-calendar3 text-salon"></i> Agenda</h1>

    <div class="d-flex align-items-center gap-2 mb-3">
        <label class="small text-muted mb-0">Filtrar por estado:</label>
        <select id="filtroEstado" class="form-select form-select-sm" style="width:auto">
            <option value="">Todas</option>
            <option value="pendiente">Pendientes</option>
            <option value="confirmada">Confirmadas</option>
            <option value="completada">Completadas</option>
        </select>
        <span class="small ms-3"><span class="badge bg-secondary">&nbsp;</span> Pendiente</span>
        <span class="small"><span class="badge bg-primary">&nbsp;</span> Confirmada</span>
        <span class="small"><span class="badge bg-success">&nbsp;</span> Completada</span>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div id="calendarioAgenda"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const el = document.getElementById('calendarioAgenda');
        const filtro = document.getElementById('filtroEstado');

        const calendar = new FullCalendar.Calendar(el, {
            locale: 'es',
            initialView: 'timeGridWeek',
            headerToolbar: { left: 'prev,next today', center: 'title', right: 'timeGridWeek,timeGridDay' },
            slotMinTime: '{{ config('salon.hora_apertura') }}:00',
            slotMaxTime: '{{ config('salon.hora_cierre') }}:00',
            height: 'auto',
            events: function (info, success, failure) {
                fetch(`{{ route('admin.agenda.eventos') }}?estado=${filtro.value}`)
                    .then(res => res.json())
                    .then(success)
                    .catch(failure);
            },
        });

        calendar.render();

        filtro.addEventListener('change', () => calendar.refetchEvents());
    });
</script>
@endpush