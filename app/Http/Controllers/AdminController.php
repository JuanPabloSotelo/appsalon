<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\View\View;
use Illuminate\Http\Request;


class AdminController extends Controller
{
    /** Panel principal del administrador: estadísticas rápidas del negocio. */
    public function index(): View
    {
        $hoy = Carbon::today();

        $citasHoy = Appointment::whereDate('fecha', $hoy)
            ->where('estado', '!=', 'cancelada')
            ->with('usuario', 'servicios')
            ->orderBy('hora')
            ->get();

        $totalClientes = User::where('admin', false)->count();

        $ingresosMes = Appointment::whereYear('fecha', $hoy->year)
            ->whereMonth('fecha', $hoy->month)
            ->whereIn('estado', ['confirmada', 'completada'])
            ->sum('total');

        $citasPendientes = Appointment::where('estado', 'pendiente')->count();

        // Citas por día en la última semana, para el gráfico
        $labelsGrafico = [];
        $datosGrafico = [];

        for ($i = 6; $i >= 0; $i--) {
            $dia = $hoy->copy()->subDays($i);
            $labelsGrafico[] = $dia->translatedFormat('d M');
            $datosGrafico[] = Appointment::whereDate('fecha', $dia)
                ->where('estado', '!=', 'cancelada')
                ->count();
        }

        return view('admin.dashboard', compact(
            'citasHoy', 'totalClientes', 'ingresosMes', 'citasPendientes', 'labelsGrafico', 'datosGrafico'
        ));
    }

    public function agenda(): View
    {
        return view('admin.agenda');
    }

    public function agendaEventos(Request $request)
    {
        $citas = Appointment::with('usuario', 'servicios')
            ->where('estado', '!=', 'cancelada')
            ->when($request->get('estado'), fn ($q, $estado) => $q->where('estado', $estado))
            ->get();

        $colores = [
            'pendiente'  => '#6c757d',
            'confirmada' => '#0d6efd',
            'completada' => '#198754',
        ];

        $eventos = $citas->map(function ($cita) use ($colores) {
            return [
                'title' => substr($cita->hora, 0, 5) . ' - ' . ($cita->usuario?->nombreCompleto() ?? 'Cliente'),
                'start' => $cita->fecha . 'T' . $cita->hora,
                'end'   => Carbon::parse($cita->fecha . ' ' . $cita->hora)->addMinutes($cita->duracion ?? 30)->format('Y-m-d\TH:i:s'),
                'color' => $colores[$cita->estado] ?? '#6c757d',
            ];
        });

        return response()->json($eventos)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

}