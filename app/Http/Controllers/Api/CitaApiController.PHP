<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CitaApiController extends Controller
{
    /** GET /api/citas/usuario/{id} — citas de un usuario puntual. */
    public function porUsuario(Request $request, int $id): JsonResponse
    {
        $autenticado = $request->user();

        if ($autenticado->id !== $id && ! $autenticado->esAdmin()) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        $citas = Appointment::where('usuarioId', $id)
            ->with('servicios')
            ->orderByDesc('fecha')
            ->orderByDesc('hora')
            ->get();

        return response()->json(['data' => $citas]);
    }

    /** POST /api/citas — crear una cita nueva. */
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'fecha'       => 'required|date',
            'hora'        => 'required',
            'servicios'   => 'required|array|min:1',
            'servicios.*' => 'exists:servicios,id',
        ]);

        $servicios = Service::whereIn('id', $datos['servicios'])->get();
        $duracion  = $servicios->sum('duracion');

        if (Appointment::seSolapaConExistente($datos['fecha'], $datos['hora'], $duracion)) {
            return response()->json(['message' => 'Ese horario ya está ocupado.'], 422);
        }

        $cita = Appointment::create([
            'usuarioId' => $request->user()->id,
            'fecha'     => $datos['fecha'],
            'hora'      => $datos['hora'],
            'duracion'  => $duracion,
            'total'     => $servicios->sum('precio'),
            'estado'    => 'pendiente',
        ]);

        $cita->servicios()->attach($servicios->pluck('id'));

        return response()->json(['data' => $cita->load('servicios')], 201);
    }

    /** PUT /api/citas/{id} — modificar una cita existente. */
    public function update(Request $request, int $id): JsonResponse
    {
        $cita = Appointment::find($id);

        if (! $cita) {
            return response()->json(['message' => 'Cita no encontrada.'], 404);
        }

        if ($cita->usuarioId !== $request->user()->id && ! $request->user()->esAdmin()) {
            return response()->json(['message' => 'No autorizado.'], 403);
        }

        $datos = $request->validate([
            'fecha'       => 'required|date',
            'hora'        => 'required',
            'servicios'   => 'required|array|min:1',
            'servicios.*' => 'exists:servicios,id',
        ]);

        $servicios = Service::whereIn('id', $datos['servicios'])->get();
        $duracion  = $servicios->sum('duracion');

        if (Appointment::seSolapaConExistente($datos['fecha'], $datos['hora'], $duracion, $cita->id)) {
            return response()->json(['message' => 'Ese horario ya está ocupado.'], 422);
        }

        $cita->update([
            'fecha'    => $datos['fecha'],
            'hora'     => $datos['hora'],
            'duracion' => $duracion,
            'total'    => $servicios->sum('precio'),
        ]);

        $cita->servicios()->sync($servicios->pluck('id'));

        return response()->json(['data' => $cita->load('servicios')]);
    }
}