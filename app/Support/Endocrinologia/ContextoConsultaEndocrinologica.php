<?php

namespace App\Support\Endocrinologia;

use App\Models\ConsultaEndocrinologica;
use App\Models\Paciente;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Resuelve la consulta que respalda un registro clínico endocrinológico.
 *
 * El expediente clínico puede iniciarse desde cualquiera de sus secciones,
 * sin obligar al profesional a completar una consulta previa en pantalla.
 */
class ContextoConsultaEndocrinologica
{
    public function resolver(Paciente $paciente, ?int $idConsulta): ConsultaEndocrinologica
    {
        if ($idConsulta !== null) {
            $consulta = ConsultaEndocrinologica::query()
                ->whereKey($idConsulta)
                ->where('id_paciente', $paciente->id_paciente)
                ->first();

            if (! $consulta) {
                throw ValidationException::withMessages([
                    'id_consulta_endocrinologica' => 'La consulta seleccionada no corresponde a esta paciente.',
                ]);
            }

            return $consulta;
        }

        $consultaExistente = $paciente->consultasEndocrinologicas()
            ->latest('fecha_consulta')
            ->latest('id_consulta_endocrinologica')
            ->first();

        if ($consultaExistente) {
            return $consultaExistente;
        }

        abort_unless(Auth::id(), 403);

        return ConsultaEndocrinologica::create([
            'id_paciente' => $paciente->id_paciente,
            'id_endocrinologo' => Auth::id(),
            'fecha_consulta' => now('America/La_Paz')->toDateString(),
            'motivo_consulta' => 'Registro clínico endocrinológico',
            'sospecha_pmos' => false,
            'sospecha_resistencia_insulina' => false,
            'estado' => 'abierta',
        ]);
    }
}
