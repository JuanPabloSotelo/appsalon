<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $fechaInicio = $request->get('fecha_inicio', now()->startOfMonth()->toDateString());
        $fechaFin    = $request->get('fecha_fin', now()->toDateString());

        $citas = Appointment::whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->with('usuario', 'servicios')
            ->orderBy('fecha')
            ->orderBy('hora')
            ->get();

        $totalCitas    = $citas->count();
        $totalIngresos = $citas->whereIn('estado', ['confirmada', 'completada'])->sum('total');

        $porEstado = [
            'pendiente'  => $citas->where('estado', 'pendiente')->count(),
            'confirmada' => $citas->where('estado', 'confirmada')->count(),
            'completada' => $citas->where('estado', 'completada')->count(),
            'cancelada'  => $citas->where('estado', 'cancelada')->count(),
        ];

        // Ingresos agrupados por día, para el gráfico
        $ingresosPorDia = $citas
            ->whereIn('estado', ['confirmada', 'completada'])
            ->groupBy(fn ($cita) => Carbon::parse($cita->fecha)->format('Y-m-d'))
            ->map(fn ($grupo) => $grupo->sum('total'))
            ->sortKeys();

        $labelsGrafico = $ingresosPorDia->keys()
            ->map(fn ($fecha) => Carbon::parse($fecha)->translatedFormat('d M'))
            ->values();
        $datosGrafico = $ingresosPorDia->values();

        return view('admin.reportes.index', compact(
            'citas', 'fechaInicio', 'fechaFin', 'totalCitas', 'totalIngresos', 'porEstado', 'labelsGrafico', 'datosGrafico'
        ));
    }
}