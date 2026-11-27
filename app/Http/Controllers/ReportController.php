<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.reportes.index', $this->obtenerDatos($request));
    }

    /** Exporta el reporte actual a CSV (se abre directo en Excel). */
    public function exportarCsv(Request $request): StreamedResponse
    {
        $datos = $this->obtenerDatos($request);
        $nombreArchivo = "reporte_citas_{$datos['fechaInicio']}_a_{$datos['fechaFin']}.csv";

        return response()->streamDownload(function () use ($datos) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF"); // BOM para que los acentos se vean bien en Excel

            fputcsv($salida, ['Fecha', 'Hora', 'Cliente', 'Servicios', 'Estado', 'Total']);

            foreach ($datos['citas'] as $cita) {
                fputcsv($salida, [
                    Carbon::parse($cita->fecha)->format('d/m/Y'),
                    substr($cita->hora, 0, 5),
                    $cita->usuario?->nombreCompleto() ?? 'Cliente eliminado',
                    $cita->servicios->pluck('nombre')->join(', '),
                    ucfirst($cita->estado),
                    $cita->total,
                ]);
            }

            fclose($salida);
        }, $nombreArchivo, ['Content-Type' => 'text/csv']);
    }

    /** Exporta el reporte actual a PDF. */
    public function exportarPdf(Request $request): Response
    {
        $datos = $this->obtenerDatos($request);

        $html = view('admin.reportes.pdf', $datos)->render();

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="reporte_citas_' . $datos['fechaInicio'] . '_a_' . $datos['fechaFin'] . '.pdf"',
        ]);
    }

    /** Lógica compartida: arma los datos del reporte según el rango de fechas. */
    private function obtenerDatos(Request $request): array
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

        $ingresosPorDia = $citas
            ->whereIn('estado', ['confirmada', 'completada'])
            ->groupBy(fn ($cita) => Carbon::parse($cita->fecha)->format('Y-m-d'))
            ->map(fn ($grupo) => $grupo->sum('total'))
            ->sortKeys();

        $labelsGrafico = $ingresosPorDia->keys()
            ->map(fn ($fecha) => Carbon::parse($fecha)->translatedFormat('d M'))
            ->values();
        $datosGrafico = $ingresosPorDia->values();

        return compact(
            'citas', 'fechaInicio', 'fechaFin', 'totalCitas', 'totalIngresos', 'porEstado', 'labelsGrafico', 'datosGrafico'
        );
    }
}