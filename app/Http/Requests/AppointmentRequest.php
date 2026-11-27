<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;

/**
 * Validación al reservar o modificar una cita.
 */
class AppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el acceso ya lo exige el middleware 'auth'
    }

    public function rules(): array
    {
        return [
            'fecha'        => ['required', 'date_format:Y-m-d'],
            'hora'         => ['required', 'date_format:H:i'],
            'servicios'    => ['required', 'array', 'min:1'],
            'servicios.*'  => ['integer', 'exists:servicios,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'fecha.required'     => 'Selecciona una fecha.',
            'hora.required'      => 'Selecciona una hora.',
            'servicios.required' => 'Elige al menos un servicio.',
            'servicios.min'      => 'Elige al menos un servicio.',
        ];
    }

    /**
     * Reglas de negocio que no se pueden expresar como una regla simple:
     * horario de atención, día cerrado, fecha pasada y solapamiento.
     */
    public function withValidator(ValidatorContract $validator): void
    {
        $validator->after(function ($validator) {
            $fecha = $this->input('fecha');
            $hora  = $this->input('hora');
            $idsServicios = $this->input('servicios', []);

            // Si fecha u hora ya fallaron el formato básico, no sigas validando sobre datos inválidos
            if ($validator->errors()->has('fecha') || $validator->errors()->has('hora')) {
                return;
            }

            $fechaCarbon = Carbon::parse($fecha);

            if ($fechaCarbon->startOfDay()->lt(now()->startOfDay())) {
                $validator->errors()->add('fecha', 'No puedes reservar en una fecha pasada.');
                return;
            }

            if (in_array($fechaCarbon->dayOfWeek, config('salon.dias_cerrados'), true)) {
                $validator->errors()->add('fecha', 'El salón está cerrado ese día.');
                return;
            }

            $servicios = Service::whereIn('id', $idsServicios)->activos()->get();
            if ($servicios->count() !== count($idsServicios)) {
                $validator->errors()->add('servicios', 'Uno de los servicios elegidos ya no está disponible.');
                return;
            }

            $duracionTotal = (int) $servicios->sum('duracion');
            $apertura = Carbon::parse("{$fecha} " . config('salon.hora_apertura'));
            $cierre   = Carbon::parse("{$fecha} " . config('salon.hora_cierre'));
            $inicio   = Carbon::parse("{$fecha} {$hora}");
            $fin      = $inicio->copy()->addMinutes($duracionTotal);

            if ($inicio->lt($apertura) || $fin->gt($cierre)) {
                $validator->errors()->add(
                    'hora',
                    'Con los servicios elegidos, la cita queda fuera del horario de atención (' .
                    config('salon.hora_apertura') . ' a ' . config('salon.hora_cierre') . ').'
                );
                return;
            }

            if ($fechaCarbon->isToday() && $inicio->lt(now())) {
                $validator->errors()->add('hora', 'Esa hora ya pasó.');
                return;
            }

            // Al editar, la ruta trae el modelo de la cita actual; se ignora a sí misma
            $ignorarId = $this->route('cita')?->id;

            if (Appointment::seSolapaConExistente($fecha, $hora, $duracionTotal, $ignorarId)) {
                $validator->errors()->add('hora', 'Ya existe una cita reservada en ese horario. Elige otra hora.');
            }
        });
    }
}