<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Cita reservada por un cliente.
 * Tabla: citas
 */
class Appointment extends Model
{
    protected $table = 'citas';

    protected $fillable = [
        'fecha',
        'hora',
        'usuarioId',
        'total',
        'duracion',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha'    => 'date',
            'total'    => 'decimal:2',
            'duracion' => 'integer',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuarioId');
    }

    public function servicios(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'citasServicios', 'citaId', 'servicioId');
    }

    /** Hora en la que termina la cita, según su duración total. */
    public function horaFin(): string
    {
        return Carbon::parse($this->hora)->addMinutes($this->duracion ?? 60)->format('H:i');
    }

    /**
     * ¿La cita propuesta (fecha, hora, duración) choca con alguna ya existente?
     * $ignorarId se usa al editar, para no comparar la cita contra sí misma.
     */
    public static function seSolapaConExistente(string $fecha, string $horaInicio, int $duracionMinutos, ?int $ignorarId = null): bool
    {
        $inicioNuevo = Carbon::parse("{$fecha} {$horaInicio}");
        $finNuevo = $inicioNuevo->copy()->addMinutes($duracionMinutos);

        return static::where('fecha', $fecha)
            ->where('estado', '!=', 'cancelada')
            ->when($ignorarId, fn ($query) => $query->where('id', '!=', $ignorarId))
            ->get()
            ->contains(function (self $cita) use ($fecha, $inicioNuevo, $finNuevo) {
                $inicioExistente = Carbon::parse("{$fecha} {$cita->hora}");
                $finExistente = $inicioExistente->copy()->addMinutes($cita->duracion ?? 60);

                // Dos rangos de tiempo se solapan si uno empieza antes de que el otro termine, en ambos sentidos
                return $inicioNuevo->lt($finExistente) && $finNuevo->gt($inicioExistente);
            });
    }
}