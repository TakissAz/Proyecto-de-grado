<?php

namespace App\Http\Controllers\Paciente;

use App\Http\Controllers\Controller;
use App\Models\ComidaPlanAlimentario;
use App\Services\Paciente\SeguimientoComidaPacienteService;
use App\Services\Notificaciones\NotificacionInternaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SeguimientoComidaController extends Controller
{
    public function guardar(Request $request, ComidaPlanAlimentario $comida, SeguimientoComidaPacienteService $service, NotificacionInternaService $notificaciones): JsonResponse
    {
        // Algunas demostraciones anteriores guardaron "baja" y "alta". La
        // interfaz y el dominio actual usan fácil, media y difícil; se traduce
        // antes de validar para que un registro previo nunca bloquee a la paciente.
        $dificultadOriginal = $request->input('dificultad_preparacion');
        if (is_string($dificultadOriginal)) {
            $equivalencias = [
                'baja' => 'facil', 'fácil' => 'facil',
                'media' => 'media',
                'alta' => 'dificil', 'difícil' => 'dificil',
            ];
            $dificultadNormalizada = $equivalencias[mb_strtolower(trim($dificultadOriginal))] ?? $dificultadOriginal;
            $request->merge(['dificultad_preparacion' => $dificultadNormalizada]);
        }

        $datos = $request->validate([
            'estado_cumplimiento' => ['required', Rule::in(['pendiente', 'completada', 'parcial', 'no_realizada', 'reemplazada'])],
            'porcentaje_consumido' => ['nullable', 'integer', 'min:0', 'max:100'],
            'nivel_agrado' => ['nullable', Rule::in(['me_gusto', 'neutral', 'no_me_gusto'])], 'desea_repetir' => ['nullable', 'boolean'],
            'nivel_saciedad' => ['nullable', Rule::in(['baja', 'media', 'alta'])], 'nivel_hambre_posterior' => ['nullable', Rule::in(['baja', 'media', 'alta'])],
            'ansiedad_posterior' => ['required', 'boolean'], 'presento_molestia' => ['required', 'boolean'],
            'tipo_molestia' => ['nullable', Rule::in(['ninguna', 'hinchazon', 'nausea', 'dolor_estomacal', 'acidez', 'diarrea', 'estreñimiento', 'hambre', 'ansiedad', 'otro'])],
            'intensidad_molestia' => ['nullable', Rule::in(['leve', 'moderada', 'severa'])],
            'dificultad_preparacion' => ['nullable', Rule::in(['facil', 'media', 'dificil'])], 'consiguio_ingredientes' => ['nullable', 'boolean'],
            'ingredientes_no_conseguidos' => ['nullable', 'array', 'max:30'],
            'ingredientes_no_conseguidos.*.id_alimento' => ['required', 'integer', 'distinct', 'exists:alimentos,id_alimento'],
            'ingredientes_no_conseguidos.*.motivo' => ['nullable', 'string', 'max:300'],
            'motivo_no_cumplimiento' => ['nullable', Rule::in(['falta_tiempo', 'no_tenia_ingredientes', 'no_me_gusto', 'me_cayo_mal', 'no_tenia_hambre', 'comi_fuera', 'olvido', 'otro'])],
            'comida_reemplazo' => ['nullable', 'string', 'max:500'], 'motivo_reemplazo' => ['nullable', 'string', 'max:500'],
            'comentario_paciente' => ['nullable', 'string', 'max:1000'], 'sugerencia_paciente' => ['nullable', 'string', 'max:1000'],
            'observacion_para_siguiente_plan' => ['nullable', 'string', 'max:1000'],
        ]);
        $reportaFaltantes = ($datos['consiguio_ingredientes'] ?? null) === false
            || ($datos['motivo_no_cumplimiento'] ?? null) === 'no_tenia_ingredientes';
        if ($reportaFaltantes && empty($datos['ingredientes_no_conseguidos'])) {
            throw ValidationException::withMessages([
                'ingredientes_no_conseguidos' => 'Selecciona los ingredientes que no conseguiste para registrar el detalle.',
            ]);
        }
        $paciente = $request->user()->paciente;
        abort_unless($paciente, 403, 'No existe un paciente vinculado a esta cuenta.');
        $seguimiento = $service->guardarSeguimiento($paciente, $comida, $datos);

        // El registro de la paciente es prioritario: una incidencia al actualizar
        // la alerta interna no debe impedir guardar desayuno, almuerzo, merienda o cena.
        try {
            $notificaciones->notificarAvanceDiario($seguimiento);
        } catch (\Throwable $exception) {
            report($exception);
        }

        return response()->json(['success' => true, 'message' => 'Seguimiento guardado correctamente.', 'data' => $seguimiento->fresh()]);
    }
}
