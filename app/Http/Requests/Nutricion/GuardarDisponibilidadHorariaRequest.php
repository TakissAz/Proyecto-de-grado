<?php

namespace App\Http\Requests\Nutricion;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GuardarDisponibilidadHorariaRequest extends FormRequest
{
    private const TIPOS = ['desayuno', 'almuerzo', 'merienda', 'cena'];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'horarios' => ['required', 'array', 'size:28'],
            'horarios.*.dia_semana' => ['required', 'integer', 'between:1,7'],
            'horarios.*.tipo_comida' => ['required', 'string', Rule::in(self::TIPOS)],
            'horarios.*.hora_desde' => ['required', 'date_format:H:i'],
            'horarios.*.hora_hasta' => ['required', 'date_format:H:i'],
            'horarios.*.observaciones' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $combinaciones = [];

            foreach ((array) $this->input('horarios', []) as $indice => $horario) {
                $dia = (int) ($horario['dia_semana'] ?? 0);
                $tipo = (string) ($horario['tipo_comida'] ?? '');
                $clave = $dia.'|'.$tipo;

                if (isset($combinaciones[$clave])) {
                    $validator->errors()->add("horarios.{$indice}.tipo_comida", 'Cada tiempo de comida debe aparecer una sola vez por día.');
                }
                $combinaciones[$clave] = true;

                $desde = (string) ($horario['hora_desde'] ?? '');
                $hasta = (string) ($horario['hora_hasta'] ?? '');
                if (preg_match('/^\d{2}:\d{2}$/', $desde)
                    && preg_match('/^\d{2}:\d{2}$/', $hasta)
                    && $hasta <= $desde) {
                    $validator->errors()->add("horarios.{$indice}.hora_hasta", 'La hora final debe ser posterior a la hora inicial.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'horarios.size' => 'Debes registrar desayuno, almuerzo, merienda y cena para los siete días.',
            'horarios.*.hora_desde.date_format' => 'La hora inicial debe tener el formato HH:MM.',
            'horarios.*.hora_hasta.date_format' => 'La hora final debe tener el formato HH:MM.',
        ];
    }
}
