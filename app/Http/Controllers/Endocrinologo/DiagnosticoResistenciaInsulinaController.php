<?php

namespace App\Http\Controllers\Endocrinologo;

use App\Http\Controllers\Controller;
use App\Models\DiagnosticoResistenciaInsulina;
use App\Models\Paciente;
use App\Services\Pacientes\DiagnosticoResistenciaInsulinaService;
use App\Support\Endocrinologia\ContextoConsultaEndocrinologica;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DiagnosticoResistenciaInsulinaController extends Controller
{
    public function __construct(
        private readonly DiagnosticoResistenciaInsulinaService $service,
        private readonly ContextoConsultaEndocrinologica $contextoConsulta,
    ) {}

    private function reglas(): array
    {
        return [
            'id_consulta_endocrinologica' => ['nullable', 'integer'],
            'fecha_diagnostico'           => ['required', 'date'],
            'homa_ir'                     => ['nullable', 'numeric', 'min:0'],
            'glucosa_ayunas'              => ['nullable', 'numeric', 'min:0'],
            'insulina_ayunas'             => ['nullable', 'numeric', 'min:0'],
            'hemoglobina_glicosilada'     => ['nullable', 'numeric', 'min:0'],
            'resistencia_confirmada'      => ['boolean'],
            'grado_resistencia'           => ['nullable', 'string', Rule::in(['no_aplica', 'leve', 'moderada', 'severa'])],
            'riesgo_diabetes'             => ['nullable', 'string', Rule::in(['no_evaluado', 'bajo', 'moderado', 'alto'])],
            'riesgo_cardiometabolico'     => ['nullable', 'string', Rule::in(['no_evaluado', 'bajo', 'moderado', 'alto'])],
            'conclusion_medica'           => ['nullable', 'string', 'max:3000'],
            'recomendaciones_medicas'     => ['nullable', 'string', 'max:3000'],
            'id_glucosa_insulina'         => ['nullable', 'integer'],
            'id_perfil_lipidico'          => ['nullable', 'integer'],
            'id_evaluacion_fisica'        => ['nullable', 'integer'],
        ];
    }

    public function store(Request $request, Paciente $paciente): RedirectResponse
    {
        $evaluacion = $this->service->evaluarCriterios($paciente);
        if (! $this->tieneDatosClinicos($evaluacion)) {
            return back()->withErrors([
                'diagnostico' => 'Registre al menos un laboratorio o evaluación física antes de generar un diagnóstico de resistencia a la insulina.',
            ]);
        }

        $validated = $request->validate($this->reglas());
        $validated['id_consulta_endocrinologica'] = $this->contextoConsulta->resolver(
            $paciente,
            isset($validated['id_consulta_endocrinologica']) ? (int) $validated['id_consulta_endocrinologica'] : null,
        )->id_consulta_endocrinologica;
        // Los valores metabólicos de una nueva versión siempre provienen del último registro clínico de la paciente.
        $validated = array_replace($validated, [
            'homa_ir' => $evaluacion['homa_ir'] ?? null,
            'glucosa_ayunas' => $evaluacion['glucosa_ayunas'] ?? null,
            'insulina_ayunas' => $evaluacion['insulina_ayunas'] ?? null,
            'hemoglobina_glicosilada' => $evaluacion['hemoglobina_glicosilada'] ?? null,
            'id_glucosa_insulina' => $evaluacion['id_glucosa_insulina'] ?? null,
            'id_perfil_lipidico' => $evaluacion['id_perfil_lipidico'] ?? null,
            'id_evaluacion_fisica' => $evaluacion['id_evaluacion_fisica'] ?? null,
        ]);
        $this->service->crear($paciente, $validated);

        return back()->with('success', 'Diagnóstico de resistencia a la insulina registrado correctamente.');
    }

    private function tieneDatosClinicos(array $evaluacion): bool
    {
        return collect([
            $evaluacion['id_glucosa_insulina'] ?? null,
            $evaluacion['id_perfil_lipidico'] ?? null,
            $evaluacion['id_evaluacion_fisica'] ?? null,
        ])->contains(fn (?int $id) => $id !== null);
    }

    public function update(Request $request, Paciente $paciente, DiagnosticoResistenciaInsulina $diagnosticoRi): RedirectResponse
    {
        $validated = $request->validate($this->reglas());
        $this->service->actualizar($diagnosticoRi, $validated);

        return back()->with('success', 'Diagnóstico de resistencia a la insulina actualizado correctamente.');
    }

    public function actualizarClinico(
        Request $request,
        DiagnosticoResistenciaInsulina $diagnostico
    ): JsonResponse {
        $request->merge([
            'grado_resistencia' => match ($request->input('grado_resistencia')) {
                'no_aplica', 'sin_resistencia' => 'no_confirmada',
                default => $request->input('grado_resistencia'),
            },
            'estado' => match ($request->input('estado')) {
                'activo' => 'registrado',
                'inactivo' => 'en_estudio',
                default => $request->input('estado'),
            },
        ]);

        $datos = $request->validate([
            'resistencia_confirmada' => ['required', 'boolean'],
            'grado_resistencia' => ['nullable', 'string', Rule::in(['leve', 'moderada', 'severa', 'no_confirmada'])],
            'riesgo_diabetes' => ['nullable', 'string', Rule::in(['no_evaluado', 'bajo', 'moderado', 'alto'])],
            'riesgo_cardiometabolico' => ['nullable', 'string', Rule::in(['no_evaluado', 'bajo', 'moderado', 'alto'])],
            'conclusion_medica' => ['nullable', 'string', 'max:3000'],
            'recomendaciones_medicas' => ['nullable', 'string', 'max:3000'],
            'estado' => ['required', 'string', Rule::in(['en_estudio', 'registrado'])],
        ]);

        $diagnostico->fill($datos);
        $diagnostico->save();

        return response()->json([
            'success' => true,
            'message' => 'Diagnóstico clínico de resistencia a la insulina actualizado correctamente.',
            'data' => $diagnostico->only(array_merge(
                ['id_diagnostico_ri'],
                array_keys($datos)
            )),
        ]);
    }
}
