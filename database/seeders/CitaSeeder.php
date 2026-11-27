<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CitaSeeder extends Seeder
{
    /**
     * Genera citas de ejemplo en varias fechas (pasadas y futuras),
     * con distintos estados, para que dashboard y reportes tengan datos reales.
     */
    public function run(): void
    {
        $cliente = User::where('email', 'cliente@appsalon.com')->first();
        $servicios = Service::activos()->get();

        if (! $cliente || $servicios->isEmpty()) {
            return; // evita fallar si los otros seeders no corrieron antes
        }

        // [offset de días desde hoy, hora, estado, cantidad de servicios de la cita]
        $plan = [
            [-20, '09:00', 'completada', 1],
            [-15, '10:30', 'completada', 2],
            [-10, '14:00', 'completada', 1],
            [-7,  '11:00', 'cancelada',  1],
            [-3,  '16:00', 'completada', 2],
            [-1,  '09:30', 'completada', 1],
            [0,   '15:00', 'confirmada', 1], // hoy
            [2,   '10:00', 'confirmada', 2],
            [5,   '13:00', 'pendiente',  1],
            [9,   '08:30', 'pendiente',  1],
        ];

        foreach ($plan as [$dias, $hora, $estado, $cantidadServicios]) {
            $elegidos = $servicios->random(min($cantidadServicios, $servicios->count()));
            $elegidos = $elegidos instanceof \Illuminate\Support\Collection ? $elegidos : collect([$elegidos]);

            $citaId = DB::table('citas')->insertGetId([
                'fecha'      => now()->addDays($dias)->toDateString(),
                'hora'       => $hora,
                'usuarioId'  => $cliente->id,
                'total'      => $elegidos->sum('precio'),
                'duracion'   => $elegidos->sum('duracion'),   // <-- esta línea es la nueva
                'estado'     => $estado,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($elegidos as $servicio) {
                DB::table('citasServicios')->insert([
                    'citaId'     => $citaId,
                    'servicioId' => $servicio->id,
                ]);
            }
        }
    }
}