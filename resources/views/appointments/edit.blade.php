@extends('layouts.app')

@section('title', 'Editar cita')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <a href="{{ route('citas.index') }}" class="text-decoration-none text-salon small">
                <i class="bi bi-arrow-left"></i> Volver a mis citas
            </a>
            <div class="card border-0 shadow-sm mt-2">
                <div class="card-body p-4">
                    <h1 class="h4 fw-bold mb-4">Editar cita</h1>
                    <form method="POST" action="{{ route('citas.update', $cita) }}">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="fecha" class="form-label">Fecha *</label>
                                <input type="date" id="fecha" name="fecha" min="{{ now()->toDateString() }}" required
                                       value="{{ old('fecha', $cita->fecha->toDateString()) }}"
                                       class="form-control @error('fecha') is-invalid @enderror">
                                @error('fecha') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="hora" class="form-label">Hora *</label>
                                <select id="hora" name="hora" required class="form-select @error('hora') is-invalid @enderror">
                                    @foreach ($horasDisponibles as $h)
                                        <option value="{{ $h }}" @selected(old('hora', substr($cita->hora, 0, 5)) === $h)>{{ $h }}</option>
                                    @endforeach
                                </select>
                                @error('hora') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <label class="form-label fw-semibold">Servicios *</label>
                        @foreach ($servicios as $servicio)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="servicios[]" value="{{ $servicio->id }}"
                                       id="s{{ $servicio->id }}"
                                       @checked(in_array($servicio->id, old('servicios', $serviciosSeleccionados)))>
                                <label class="form-check-label d-flex justify-content-between" for="s{{ $servicio->id }}">
                                    <span>{{ $servicio->nombre }} <small class="text-muted">({{ $servicio->duracion }} min)</small></span>
                                    <span>${{ number_format($servicio->precio, 0, ',', '.') }}</span>
                                </label>
                            </div>
                        @endforeach
                        @error('servicios') <div class="text-danger small mt-1">{{ $message }}</div> @enderror

                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-salon"><i class="bi bi-check-lg"></i> Guardar cambios</button>
                            <a href="{{ route('citas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection