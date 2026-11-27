<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\View\View;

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
}