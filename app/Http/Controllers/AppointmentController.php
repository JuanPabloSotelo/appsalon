<?php

namespace App\Http\Controllers;

use App\Http\Requests\AppointmentRequest;
use App\Models\Appointment;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    /** Lista de citas del cliente autenticado. */
    public function index(): View
    {
        $citas = Appointment::where('usuarioId', auth()->id())
            ->with('servicios')
            ->orderByDesc('fecha')
            ->orderByDesc('hora')
            ->paginate(10);

        return view('appointments.index', compact('citas'));
    }

    /** Formulario de reserva: calendario + selección de servicios. */
    public function create(): View
    {
        $servicios = Service::activos()->orderBy('nombre')->get();

        return view('appointments.create', compact('servicios'));
    }

    /** Horarios ocupados en el rango que FullCalendar está mostrando. */
    public function disponibilidad(Request $request): JsonResponse
    {
        $inicio = Carbon::parse($request->query('start'))->toDateString();
        $fin    = Carbon::parse($request->query('end'))->toDateString();

        $citas = Appointment::where('estado', '!=', 'cancelada')
            ->whereBetween('fecha', [$inicio, $fin])
            ->get();

        $eventos = $citas->map(function (Appointment $cita) {
            $inicioCita = Carbon::parse($cita->fecha->toDateString() . ' ' . $cita->hora);
            $finCita = $inicioCita->copy()->addMinutes($cita->duracion ?? 60);

            return [
                'title'   => 'Ocupado',
                'start'   => $inicioCita->toIso8601String(),
                'end'     => $finCita->toIso8601String(),
                'display' => 'background',
                'color'   => '#dc3545',
            ];
        });

        return response()->json($eventos)->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /** Guarda una cita nueva. */
    public function store(AppointmentRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $servicios = Service::whereIn('id', $datos['servicios'])->get();

        $cita = Appointment::create([
            'fecha'     => $datos['fecha'],
            'hora'      => $datos['hora'],
            'usuarioId' => auth()->id(),
            'total'     => $servicios->sum('precio'),
            'duracion'  => $servicios->sum('duracion'),
            'estado'    => 'confirmada',
        ]);

        $cita->servicios()->attach($servicios->pluck('id'));

        $this->enviarCorreoCita($cita, 'confirmada');

        return redirect()->route('citas.index')->with(
            'success',
            'Cita reservada para el ' . Carbon::parse($cita->fecha)->translatedFormat('d \d\e F') . ' a las ' . substr($cita->hora, 0, 5) . '.'
        );
    }

    /** Formulario de edición: fecha, hora y servicios. */
    public function edit(Appointment $cita): View
    {
        $this->autorizarPropia($cita);

        if (! in_array($cita->estado, ['pendiente', 'confirmada'], true)) {
            abort(403, 'Esta cita ya no se puede modificar.');
        }

        $servicios = Service::activos()->orderBy('nombre')->get();
        $serviciosSeleccionados = $cita->servicios->pluck('id')->toArray();
        $horasDisponibles = $this->horasDisponibles();

        return view('appointments.edit', compact('cita', 'servicios', 'serviciosSeleccionados', 'horasDisponibles'));
    }

    /** Actualiza fecha, hora y servicios de una cita existente. */
    public function update(AppointmentRequest $request, Appointment $cita): RedirectResponse
    {
        $this->autorizarPropia($cita);

        if (! in_array($cita->estado, ['pendiente', 'confirmada'], true)) {
            abort(403, 'Esta cita ya no se puede modificar.');
        }

        $datos = $request->validated();
        $servicios = Service::whereIn('id', $datos['servicios'])->get();

        $cita->update([
            'fecha'    => $datos['fecha'],
            'hora'     => $datos['hora'],
            'total'    => $servicios->sum('precio'),
            'duracion' => $servicios->sum('duracion'),
        ]);

        $cita->servicios()->sync($servicios->pluck('id'));

        $this->enviarCorreoCita($cita, 'modificada');

        return redirect()->route('citas.index')->with('success', 'Cita modificada correctamente.');
    }

    /** Cancela una cita (no la borra, para conservar el historial). */
    public function cancelar(Appointment $cita): RedirectResponse
    {
        $this->autorizarPropia($cita);

        if ($cita->estado === 'cancelada') {
            return redirect()->route('citas.index')->with('error', 'Esta cita ya estaba cancelada.');
        }

        if ($cita->estado === 'completada') {
            return redirect()->route('citas.index')->with('error', 'No puedes cancelar una cita ya completada.');
        }

        $cita->update(['estado' => 'cancelada']);

        $this->enviarCorreoCita($cita, 'cancelada');

        return redirect()->route('citas.index')->with('success', 'Cita cancelada correctamente.');
    }

    /** Solo el dueño de la cita o un administrador pueden editarla/cancelarla. */
    private function autorizarPropia(Appointment $cita): void
    {
        if ($cita->usuarioId !== auth()->id() && ! auth()->user()->esAdmin()) {
            abort(403, 'No puedes modificar una cita que no es tuya.');
        }
    }

    /** Lista de horas posibles dentro del horario de atención (para el formulario de edición). */
    private function horasDisponibles(): array
    {
        $horas = [];
        $actual = Carbon::parse(config('salon.hora_apertura'));
        $cierre = Carbon::parse(config('salon.hora_cierre'));

        while ($actual->lt($cierre)) {
            $horas[] = $actual->format('H:i');
            $actual->addMinutes(config('salon.intervalo_minutos'));
        }

        return $horas;
    }

    /** Envía un correo de confirmación, modificación o cancelación de cita. */
    private function enviarCorreoCita(Appointment $cita, string $tipo): void
    {
        $cita->loadMissing('usuario', 'servicios');
        $usuario = $cita->usuario;

        if (! $usuario) {
            return;
        }

        $servicios = $cita->servicios->pluck('nombre')->join(', ');
        $fecha = Carbon::parse($cita->fecha)->translatedFormat('d \d\e F \d\e Y');
        $hora = substr($cita->hora, 0, 5);
        $total = number_format($cita->total, 0, ',', '.');

        $asuntos = [
            'confirmada' => 'Confirmación de tu cita - AppSalon',
            'modificada' => 'Tu cita fue modificada - AppSalon',
            'cancelada'  => 'Tu cita fue cancelada - AppSalon',
        ];

        $cuerpos = [
            'confirmada' => "Hola {$usuario->nombre},\n\nTu cita quedó confirmada para el {$fecha} a las {$hora}.\nServicios: {$servicios}\nTotal: \${$total}\n\nGracias por elegir AppSalon.",
            'modificada' => "Hola {$usuario->nombre},\n\nTu cita fue modificada.\nNueva fecha: {$fecha} a las {$hora}.\nServicios: {$servicios}\nTotal: \${$total}\n\nSi no reconoces este cambio, contáctanos.",
            'cancelada'  => "Hola {$usuario->nombre},\n\nTu cita del {$fecha} a las {$hora} fue cancelada.\n\nPuedes reservar una nueva cita cuando quieras.",
        ];

        try {
            Mail::raw($cuerpos[$tipo], fn ($mensaje) => $mensaje->to($usuario->email)->subject($asuntos[$tipo]));
        } catch (\Throwable $e) {
            Log::error("No se pudo enviar el correo de cita ({$tipo}): " . $e->getMessage());
        }
    }
}