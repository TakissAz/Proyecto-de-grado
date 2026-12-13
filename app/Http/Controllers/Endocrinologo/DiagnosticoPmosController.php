<?php

namespace App\Http\Controllers\Endocrinologo;

use App\Http\Controllers\Controller;
use App\Models\DiagnosticoPmos;
use App\Models\Paciente;
use App\Services\Pacientes\DiagnosticoPmosService;
use App\Support\Endocrinologia\ContextoConsultaEndocrinologica;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DiagnosticoPmosController extends Controller
{
    public function __construct(
        private readonly DiagnosticoPmosService $service,
        private readonly ContextoConsultaEndocrinologica $contextoConsulta,
    ) {}

    private function reglas(): array
    {
        return [
            'id_consulta_endocrinologica'           => ['nullable', 'integer'],
            'fecha_diagnostico'                     => ['required', 'date'],
            'cumple_alteracion_ovulatoria'          => ['boolean'],
            'cumple_hiperandrogenismo_clinico'      => ['boolean'],
            'cumple_hiperandrogenismo_bioquimico'   => ['boolean'],
            'cumple_hiperandrogenismo'              => ['boolean'],
            'tipo_hiperandrogenismo'                => ['nullable', 'string', 'max:50'],
            'cumple_morfologia_ovarica'             => ['boolean'],
            'total_criterios_rotterdam'             => ['nullable', 'integer', 'min:0', 'max:3'],
            'fenotipo_pmos'                         => ['nullable', 'string', Rule::in(['A_clasico_completo', 'B_hiperandrogenico_anovulatorio', 'C_ovulatorio', 'D_no_hiperandrogenico', 'no_clasificado'])],
            'diagnostico_confirmado'                => ['boolean'],
            'diagnosticos_diferenciales_descartados'=> ['boolean'],
            'severidad_clinica'                     => ['nullable', 'string', Rule::in(['no_clasificada', 'leve', 'moderada', 'severa'])],
            'riesgo_metabolico'                     => ['nullable', 'string', Rule::in(['no_evaluado', 'bajo', 'moderado', 'alto'])],
            'conclusion_medica'                     => ['nullable', 'string', 'max:3000'],
            'recomendaciones_medicas'               => ['nullable', 'string', 'max:3000'],
            // IDs de relaciones opcionales
            'id_historia_menstrual'                 => ['nullable', 'integer'],
            'id_historia_hiperandrogenica'          => ['nullable', 'integer'],
            'id_perfil_androgenico'                 => ['nullable', 'integer'],
            'id_perfil_gonadotropo'                 => ['nullable', 'integer'],
            'id_diferencial_endocrino'              => ['nullable', 'integer'],
            'id_ecografia'                          => ['nullable', 'integer'],
        ];
    }

    public function store(Request $request, Paciente $paciente): RedirectResponse
    {
        $evaluacion = $this->service->evaluarCriterios($paciente);
        if (! $this->tieneDatosClinicos($evaluacion)) {
            return back()->withErrors([
                'diagnostico' => 'Registre al menos un dato clínico o estudio antes de generar un diagnóstico SOMP.',
            ]);
        }

        $request->merge([
            'fenotipo_pmos' => $this->normalizarFenotipoRegistro(
                $request->input('fenotipo_pmos')
            ),
        ]);

        $validated = $request->validate($this->reglas());
        $confirmacionProfesional = (bool) ($validated['diagnostico_confirmado'] ?? false);
        $validated['id_consulta_endocrinologica'] = $this->contextoConsulta->resolver(
            $paciente,
            isset($validated['id_consulta_endocrinologica']) ? (int) $validated['id_consulta_endocrinologica'] : null,
        )->id_consulta_endocrinologica;
        // Los criterios y sus vínculos se toman de los registros clínicos actuales de la paciente.
        foreach ([
            'cumple_alteracion_ovulatoria', 'cumple_hiperandrogenismo_clinico',
            'cumple_hiperandrogenismo_bioquimico', 'cumple_hiperandrogenismo',
            'tipo_hiperandrogenismo', 'cumple_morfologia_ovarica',
            'total_criterios_rotterdam', 'diagnosticos_diferenciales_descartados',
            'id_historia_menstrual', 'id_historia_hiperandrogenica', 'id_perfil_androgenico',
            'id_diferencial_endocrino', 'id_ecografia',
        ] as $campo) {
            $validated[$campo] = $evaluacion[$campo] ?? null;
        }
        // La primera propuesta siempre se estratifica con los datos clínicos más recientes.
        // El endocrinólogo puede ajustar los valores después desde la edición clínica.
        $validated['fenotipo_pmos'] = $this->normalizarFenotipoRegistro($evaluacion['fenotipo_sugerido'] ?? null);
        $validated['severidad_clinica'] = $evaluacion['severidad_clinica_sugerida'] ?? 'no_clasificada';
        $validated['riesgo_metabolico'] = $evaluacion['riesgo_metabolico_sugerido'] ?? 'no_evaluado';
        // El motor confirma automáticamente cuando toda la evidencia está
        // completa. El endocrinólogo también puede dejar una confirmación
        // profesional explícita, conservando la advertencia de diferenciales
        // pendientes en la trazabilidad clínica.
        $validated['diagnostico_confirmado'] = $confirmacionProfesional
            || ($evaluacion['diagnostico_sugerido'] ?? null) === 'compatible_pmos';
        $this->service->crear($paciente, $validated);

        return back()->with('success', 'Diagnóstico SOMP registrado correctamente.');
    }

    private function tieneDatosClinicos(array $evaluacion): bool
    {
        return collect([
            $evaluacion['id_historia_menstrual'] ?? null,
            $evaluacion['id_historia_hiperandrogenica'] ?? null,
            $evaluacion['id_perfil_androgenico'] ?? null,
            $evaluacion['id_diferencial_endocrino'] ?? null,
            $evaluacion['id_ecografia'] ?? null,
        ])->contains(fn (?int $id) => $id !== null);
    }

    private function normalizarFenotipoRegistro(?string $fenotipo): string
    {
        return match ($fenotipo) {
            'A' => 'A_clasico_completo',
            'B' => 'B_hiperandrogenico_anovulatorio',
            'C' => 'C_ovulatorio',
            'D' => 'D_no_hiperandrogenico',
            'no_aplica', '', null => 'no_clasificado',
            default => $fenotipo,
        };
    }

    public function update(Request $request, Paciente $paciente, DiagnosticoPmos $diagnostico): RedirectResponse
    {
        $validated = $request->validate($this->reglas());
        $this->service->actualizar($diagnostico, $validated);

        return back()->with('success', 'Diagnóstico SOMP actualizado correctamente.');
    }

    public function actualizarClinico(Request $request, DiagnosticoPmos $diagnostico): JsonResponse
    {
        $paciente = $diagnostico->paciente;
        $evaluacionActual = $paciente ? $this->service->evaluarCriterios($paciente) : null;
        $request->merge([
            'fenotipo_pmos' => match ($request->input('fenotipo_pmos')) {
                'A_clasico_completo' => 'A',
                'B_hiperandrogenico_anovulatorio' => 'B',
                'C_ovulatorio' => 'C',
                'D_no_hiperandrogenico' => 'D',
                default => $request->input('fenotipo_pmos'),
            },
            'tipo_hiperandrogenismo' => match ($request->input('tipo_hiperandrogenismo')) {
                'clinico_y_bioquimico', 'clinico_bioquimico' => 'mixto',
                default => $request->input('tipo_hiperandrogenismo'),
            },
            'estado' => match ($request->input('estado')) {
                'activo' => 'registrado',
                'inactivo' => 'en_estudio',
                default => $request->input('estado'),
            },
        ]);

        $datos = $request->validate([
            'diagnostico_confirmado' => ['required', 'boolean'],
            'fenotipo_pmos' => ['nullable', 'string', Rule::in(['A', 'B', 'C', 'D', 'no_clasificado', 'no_aplica'])],
            'severidad_clinica' => ['nullable', 'string', Rule::in(['no_clasificada', 'leve', 'moderada', 'severa'])],
            'riesgo_metabolico' => ['nullable', 'string', Rule::in(['no_evaluado', 'bajo', 'moderado', 'alto'])],
            'tipo_hiperandrogenismo' => ['required', 'string', Rule::in(['clinico', 'bioquimico', 'mixto', 'ninguno'])],
            'conclusion_medica' => ['nullable', 'string', 'max:3000'],
            'recomendaciones_medicas' => ['nullable', 'string', 'max:3000'],
            'estado' => ['required', 'string', Rule::in(['en_estudio', 'registrado'])],
        ]);

        $datos['fenotipo_pmos'] ??= 'no_aplica';
        $datos['severidad_clinica'] ??= 'no_clasificada';
        $datos['riesgo_metabolico'] ??= 'no_evaluado';
        $confirmacionProfesional = (bool) $datos['diagnostico_confirmado'];
        // La confirmación no depende de que el usuario marque una casilla: el motor
        // la propone nuevamente con las fuentes clínicas actuales. La decisión
        // explícita del endocrinólogo se conserva como confirmación profesional.
        if ($evaluacionActual !== null) {
            $datos['diagnostico_confirmado'] = $confirmacionProfesional
                || ($evaluacionActual['diagnostico_sugerido'] ?? null) === 'compatible_pmos';
        }
        if (($evaluacionActual['fenotipo_sugerido'] ?? null) !== null) {
            $datos['fenotipo_pmos'] = $this->normalizarFenotipoRegistro($evaluacionActual['fenotipo_sugerido']);
        }

        $diagnostico->fill($datos);
        $diagnostico->save();

        return response()->json([
            'success' => true,
            'message' => 'Diagnóstico clínico SOMP actualizado correctamente.',
            'data' => $diagnostico->only(array_merge(
                ['id_diagnostico_pmos'],
                array_keys($datos)
            )),
        ]);
    }
}
