<?php

namespace App\Http\Controllers\Endocrinologo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pacientes\StorePacienteRequest;
use App\Http\Requests\Pacientes\UpdatePacienteRequest;
use App\Http\Resources\PacienteResource;
use App\Http\Resources\PerfilClinicoResource;
use App\Models\DiagnosticoPmos;
use App\Models\DiagnosticoResistenciaInsulina;
use App\Models\Paciente;
use App\Services\Pacientes\PacienteService;
use App\Services\Pacientes\PerfilClinicoService;
use App\Services\Endocrinologia\PanelClinicoEndocrinologicoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class PacienteController extends Controller
{
    public function __construct(
        private readonly PacienteService $pacienteService,
        private readonly PerfilClinicoService $perfilClinicoService,
        private readonly PanelClinicoEndocrinologicoService $panelClinicoService,
    ) {
    }

    public function index(Request $request): Response
    {
        return Inertia::render('Endocrinologo/Pacientes/Index', [
            'pacientes' => PacienteResource::collection(
                $this->pacienteService->listar($request->only(['buscar', 'estado']))
            ),
            'filtros' => [
                'buscar' => $request->input('buscar', ''),
                'estado' => $request->input('estado', ''),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Endocrinologo/Pacientes/Create');
    }

    public function store(StorePacienteRequest $request): RedirectResponse
    {
        $paciente = $this->pacienteService->crear($request->validated());

        return redirect()
            ->route('endocrinologo.pacientes.index')
            ->with('nueva_consulta_paciente_id', $paciente->id_paciente)
            ->with('success', 'Paciente registrado. Puedes iniciar la primera consulta desde su perfil.');
    }

    public function show(Paciente $paciente): Response
    {
        return Inertia::render('Endocrinologo/Pacientes/Show', [
            'paciente' => new PacienteResource($this->pacienteService->cargar($paciente)),
        ]);
    }

    public function edit(Paciente $paciente): Response
    {
        return Inertia::render('Endocrinologo/Pacientes/Edit', [
            'paciente' => new PacienteResource($this->pacienteService->cargar($paciente)),
        ]);
    }

    public function update(UpdatePacienteRequest $request, Paciente $paciente): RedirectResponse
    {
        $this->pacienteService->actualizar($paciente, $request->validated());

        return redirect()
            ->route('endocrinologo.pacientes.index')
            ->with('success', 'Paciente actualizado correctamente.');
    }

    public function activar(Paciente $paciente): RedirectResponse
    {
        $this->pacienteService->cambiarEstado($paciente, 'activo');

        return back()->with('success', 'Paciente activado correctamente.');
    }

    public function inactivar(Paciente $paciente): RedirectResponse
    {
        $this->pacienteService->cambiarEstado($paciente, 'inactivo');

        return back()->with('success', 'Paciente inactivado correctamente.');
    }

    public function perfilClinico(Paciente $paciente): Response
    {
        $perfil = $this->perfilClinicoService->obtener($paciente);

        return Inertia::render('Endocrinologo/Pacientes/PerfilClinico/Index', [
            'perfil' => new PerfilClinicoResource($perfil),
            'panel_endocrinologico' => $this->panelClinicoService->construir($paciente),
        ]);
    }

    public function historialDiagnosticos(Paciente $paciente): Response
    {
        $paciente->loadMissing('user');
        $pmos = $paciente->diagnosticosPmos()
            ->with('endocrinologo:id,name')
            ->latest('fecha_diagnostico')
            ->latest('id_diagnostico_pmos')
            ->get();
        $ri = $paciente->diagnosticosResistenciaInsulina()
            ->with('endocrinologo:id,name')
            ->latest('fecha_diagnostico')
            ->latest('id_diagnostico_ri')
            ->get();

        $actividades = Activity::query()
            ->with('causer:id,name')
            ->where(function ($query) use ($pmos, $ri) {
                $query->where(function ($interno) use ($pmos) {
                    $interno->where('subject_type', DiagnosticoPmos::class)
                        ->whereIn('subject_id', $pmos->pluck('id_diagnostico_pmos'));
                })->orWhere(function ($interno) use ($ri) {
                    $interno->where('subject_type', DiagnosticoResistenciaInsulina::class)
                        ->whereIn('subject_id', $ri->pluck('id_diagnostico_ri'));
                });
            })
            ->latest()
            ->get()
            ->groupBy(fn (Activity $actividad) => $actividad->subject_type.':'.$actividad->subject_id);

        return Inertia::render('Endocrinologo/Pacientes/PerfilClinico/HistorialDiagnosticos', [
            'paciente' => [
                'id_paciente' => $paciente->id_paciente,
                'nombre_completo' => trim(collect([
                    $paciente->nombres, $paciente->apellido_paterno, $paciente->apellido_materno,
                ])->filter()->join(' ')),
                'ci' => $paciente->ci,
                'avatar_url' => $paciente->user?->avatar_url,
            ],
            'pmos' => $this->versionesPmos($pmos, $actividades),
            'resistencia_insulina' => $this->versionesRi($ri, $actividades),
        ]);
    }

    private function versionesPmos($registros, $actividades): array
    {
        $total = $registros->count();

        return $registros->values()->map(function (DiagnosticoPmos $registro, int $indice) use ($actividades, $total) {
            $clave = DiagnosticoPmos::class.':'.$registro->getKey();

            return [
                'id' => $registro->getKey(),
                'version' => $total - $indice,
                'fecha_diagnostico' => $registro->fecha_diagnostico?->format('Y-m-d'),
                'registrado_el' => $registro->created_at?->toIso8601String(),
                'actualizado_el' => $registro->updated_at?->toIso8601String(),
                'responsable' => $registro->endocrinologo?->name ?? 'Profesional no disponible',
                'confirmado' => (bool) $registro->diagnostico_confirmado,
                'resultado' => $registro->fenotipo_pmos,
                'resumen' => $registro->total_criterios_rotterdam.' de 3 criterios de Rotterdam',
                'cambios' => $this->formatearActividades($actividades->get($clave, collect())),
            ];
        })->all();
    }

    private function versionesRi($registros, $actividades): array
    {
        $total = $registros->count();

        return $registros->values()->map(function (DiagnosticoResistenciaInsulina $registro, int $indice) use ($actividades, $total) {
            $clave = DiagnosticoResistenciaInsulina::class.':'.$registro->getKey();

            return [
                'id' => $registro->getKey(),
                'version' => $total - $indice,
                'fecha_diagnostico' => $registro->fecha_diagnostico?->format('Y-m-d'),
                'registrado_el' => $registro->created_at?->toIso8601String(),
                'actualizado_el' => $registro->updated_at?->toIso8601String(),
                'responsable' => $registro->endocrinologo?->name ?? 'Profesional no disponible',
                'confirmado' => (bool) $registro->resistencia_confirmada,
                'resultado' => $registro->grado_resistencia,
                'resumen' => $registro->homa_ir !== null ? 'HOMA-IR: '.$registro->homa_ir : 'Sin HOMA-IR registrado',
                'cambios' => $this->formatearActividades($actividades->get($clave, collect())),
            ];
        })->all();
    }

    private function formatearActividades($actividades): array
    {
        $etiquetas = [
            'fecha_diagnostico' => 'Fecha del diagnóstico', 'diagnostico_confirmado' => 'Diagnóstico confirmado',
            'fenotipo_pmos' => 'Fenotipo SOMP', 'total_criterios_rotterdam' => 'Criterios de Rotterdam',
            'cumple_alteracion_ovulatoria' => 'Alteración ovulatoria', 'cumple_hiperandrogenismo' => 'Hiperandrogenismo',
            'cumple_morfologia_ovarica' => 'Morfología ovárica', 'diagnosticos_diferenciales_descartados' => 'Diferenciales descartados',
            'severidad_clinica' => 'Severidad clínica', 'riesgo_metabolico' => 'Riesgo metabólico',
            'resistencia_confirmada' => 'Resistencia confirmada', 'grado_resistencia' => 'Grado de resistencia',
            'riesgo_diabetes' => 'Riesgo de diabetes', 'riesgo_cardiometabolico' => 'Riesgo cardiometabólico',
            'homa_ir' => 'HOMA-IR', 'glucosa_ayunas' => 'Glucosa en ayunas', 'insulina_ayunas' => 'Insulina en ayunas',
            'hemoglobina_glicosilada' => 'HbA1c', 'conclusion_medica' => 'Conclusión médica', 'recomendaciones_medicas' => 'Recomendaciones médicas',
        ];

        return $actividades->map(function (Activity $actividad) use ($etiquetas) {
            $propiedades = $actividad->properties;
            $antes = (array) $propiedades->get('old', []);
            $despues = (array) $propiedades->get('attributes', []);
            $campos = collect($despues)
                ->filter(fn ($valor, $campo) => array_key_exists($campo, $antes) && $antes[$campo] !== $valor)
                ->map(fn ($valor, $campo) => [
                    'campo' => $etiquetas[$campo] ?? str_replace('_', ' ', ucfirst($campo)),
                    'antes' => $this->valorAuditoria($antes[$campo]),
                    'despues' => $this->valorAuditoria($valor),
                ])->values()->all();

            return [
                'evento' => $actividad->event === 'created' ? 'Versión registrada' : ($actividad->event === 'updated' ? 'Cambios registrados' : ucfirst((string) $actividad->event)),
                'fecha' => $actividad->created_at?->toIso8601String(),
                'responsable' => $actividad->causer?->name ?? 'Proceso del sistema',
                'campos' => $campos,
            ];
        })->values()->all();
    }

    private function valorAuditoria(mixed $valor): string
    {
        if (is_bool($valor)) return $valor ? 'Sí' : 'No';
        if ($valor === null || $valor === '') return 'Sin dato';
        if (is_array($valor)) return implode(', ', array_map(fn ($item) => (string) $item, $valor));

        return str_replace('_', ' ', (string) $valor);
    }
}
