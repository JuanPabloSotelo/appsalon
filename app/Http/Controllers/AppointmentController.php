<?php

namespace App\Http\Controllers;

use App\Http\Requests\AppointmentRequest;
use App\Models\Appointment;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    /**
     * Devuelve, en JSON, los horarios ya ocupados en el rango de fechas
     * que FullCalendar está mostrando. Se usan como eventos de fondo.
     */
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

        return response()->json($eventos);
    }

    /** Guarda una cita nueva (ya validada en AppointmentRequest). */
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

        return redirect()->route('citas.index')->with(
            'success',
            'Cita reservada para el ' . Carbon::parse($cita->fecha)->translatedFormat('d \d\e F') . ' a las ' . $cita->hora . '.'
        );
    }
}