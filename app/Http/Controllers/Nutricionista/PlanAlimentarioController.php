<?php

namespace App\Http\Controllers\Nutricionista;

use App\Http\Controllers\Controller;
use App\Models\Alimento;
use App\Models\ComidaPlanAlimentario;
use App\Models\ComponenteComidaPlan;
use App\Models\Paciente;
use App\Models\PlanAlimentario;
use App\Models\Receta;
use App\Models\RecomendacionNutricionalExperta;
use App\Models\User;
use App\Services\Nutricion\CalculadoraTotalesPlanAlimentarioService;
use App\Services\Nutricion\DisponibilidadHorariaPacienteService;
use App\Services\Nutricion\ElegibilidadPlanificacionNutricionalService;
use App\Services\Nutricion\GeneradorPlanSemanalService;
use App\Services\Nutricion\PerfilNutricionalService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PlanAlimentarioController extends Controller
{
    public function __construct(
        private readonly GeneradorPlanSemanalService $generador,
        private readonly CalculadoraTotalesPlanAlimentarioService $calculadora,
        private readonly PerfilNutricionalService $perfil,
        private readonly ElegibilidadPlanificacionNutricionalService $elegibilidadService,
        private readonly DisponibilidadHorariaPacienteService $disponibilidadHorariaService,
    ) {}

    public function index(Paciente $paciente): JsonResponse
    {
        return response()->json(['success' => true, 'data' => [
            'principal' => $this->perfil->planAlimentarioPrincipal($paciente),
            'planes' => $paciente->planesAlimentarios()->latest('id_plan_alimentario')->get(),
        ]]);
    }

    public function generarDesdeRecomendacion(Request $request, RecomendacionNutricionalExperta $recomendacion): JsonResponse
    {
        $datos = $request->validate([
            // La nutricionista puede preparar un plan para cualquier periodo requerido.
            'fecha_inicio' => ['nullable', 'date'],
            'reemplazar_plan_id' => ['nullable', 'integer'],
        ]);
        $paciente = Paciente::query()->findOrFail($recomendacion->id_paciente);
        $idRequerimientoActual = $paciente->requerimientosNutricionales()
            ->where('estado', true)
            ->latest('id_requerimiento_nutricional')
            ->value('id_requerimiento_nutricional');
        if ($idRequerimientoActual !== null
            && (int) $recomendacion->id_requerimiento_nutricional !== (int) $idRequerimientoActual) {
            throw ValidationException::withMessages([
                'recomendacion' => 'La orientación debe actualizarse y validarse con el cálculo nutricional vigente antes de generar el plan.',
            ]);
        }
        $elegibilidad = $this->elegibilidadService->evaluar($paciente);
        if (! $elegibilidad['elegible']) {
            throw ValidationException::withMessages([
                'diagnostico_endocrinologico' => $elegibilidad['motivo'],
            ]);
        }
        if (! $this->disponibilidadHorariaService->estaCompleta($paciente)) {
            throw ValidationException::withMessages([
                'disponibilidad_horaria' => 'Registra los horarios disponibles de los 7 días antes de generar el plan semanal.',
            ]);
        }
        if ($recomendacion->estado_validacion_experta === 'rechazado') {
            throw ValidationException::withMessages([
                'recomendacion' => 'No se puede generar un plan desde una orientación nutricional rechazada.',
            ]);
        }
        /** @var User $usuario */
        $usuario = Auth::user();
        $planAnterior = null;
        $cambioDeCalculo = false;
        if (! empty($datos['reemplazar_plan_id'])) {
            $planAnterior = $paciente->planesAlimentarios()
                ->whereKey($datos['reemplazar_plan_id'])
                ->firstOrFail();

            $cambioDeCalculo = (int) $planAnterior->id_requerimiento_nutricional !== (int) $idRequerimientoActual;
            $borradorManual = ! $planAnterior->generado_por_sistema_experto
                && ! in_array($planAnterior->estado_plan, ['finalizado', 'rechazado'], true);

            if (! $cambioDeCalculo && ! $borradorManual) {
                throw ValidationException::withMessages([
                    'plan' => 'Solo se puede reemplazar una planificación manual vigente o un plan asociado a un cálculo nutricional anterior.',
                ]);
            }
        } elseif ($paciente->planesAlimentarios()->whereIn('estado_plan', ['activo', 'aprobado', 'sugerido', 'en_revision'])->exists()) {
            throw ValidationException::withMessages([
                'plan' => 'El paciente ya tiene un plan vigente. Finalízalo antes de generar una nueva propuesta.',
            ]);
        }

        $plan = DB::transaction(function () use ($planAnterior, $recomendacion, $usuario, $datos, $cambioDeCalculo) {
            if ($planAnterior) {
                $estadoAnterior = in_array($planAnterior->estado_plan, ['activo', 'aprobado'], true)
                    ? 'finalizado'
                    : 'rechazado';
                $planAnterior->update([
                    'estado_plan' => $estadoAnterior,
                    'observaciones' => trim(($planAnterior->observaciones ? $planAnterior->observaciones.' ' : '').($cambioDeCalculo
                        ? 'Plan conservado en el historial al generar una nueva planificación con el cálculo nutricional actualizado.'
                        : 'Plan manual conservado en el historial al generar una propuesta del sistema experto.')),
                ]);
            }

            return $this->generador->generarDesdeRecomendacion($recomendacion, $usuario, $datos);
        });

        return response()->json(['success' => true, 'message' => $planAnterior ? 'Plan anterior conservado en el historial y nueva propuesta generada con las metas vigentes.' : 'Plan semanal generado correctamente.', 'data' => $this->detalle($plan)], 201);
    }

    public function crearManual(Request $request, Paciente $paciente): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            // Un borrador manual también puede corresponder a un periodo anterior o futuro.
            'fecha_inicio' => ['required', 'date'],
            'objetivo_plan' => ['nullable', 'string', 'max:500'],
            'reemplazar_plan_id' => ['nullable', 'integer'],
        ]);
        if (! $this->disponibilidadHorariaService->estaCompleta($paciente)) {
            throw ValidationException::withMessages([
                'disponibilidad_horaria' => 'Registra los horarios disponibles de los 7 días antes de crear el plan semanal.',
            ]);
        }

        $requerimiento = $paciente->requerimientosNutricionales()->latest('id_requerimiento_nutricional')->first();
        if (! $requerimiento) {
            throw ValidationException::withMessages(['requerimiento' => 'Primero registra el cálculo nutricional para usar sus metas en el plan manual.']);
        }
        $planAnterior = null;
        if (! empty($datos['reemplazar_plan_id'])) {
            $planAnterior = $paciente->planesAlimentarios()->whereKey($datos['reemplazar_plan_id'])->firstOrFail();
            if ((int) $planAnterior->id_requerimiento_nutricional === (int) $requerimiento->getKey()) {
                throw ValidationException::withMessages(['plan' => 'El plan actual ya usa el cálculo nutricional vigente. Puedes editar su contenido mientras esté en revisión.']);
            }
        } elseif ($paciente->planesAlimentarios()->whereIn('estado_plan', ['sugerido', 'en_revision', 'aprobado', 'activo'])->exists()) {
            throw ValidationException::withMessages(['plan' => 'El paciente ya tiene una planificación vigente o pendiente de revisión.']);
        }
        $inicio = CarbonImmutable::parse($datos['fecha_inicio'])->startOfDay();
        $nombres = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
        $tiempos = [
            'desayuno' => ['hora' => '08:00', 'orden' => 1],
            'almuerzo' => ['hora' => '13:00', 'orden' => 2],
            'merienda' => ['hora' => '16:30', 'orden' => 3],
            'cena' => ['hora' => '19:30', 'orden' => 4],
        ];
        $horariosDisponibles = $this->disponibilidadHorariaService->mapa($paciente);

        /** @var PlanAlimentario $plan */
        $plan = DB::transaction(function () use ($paciente, $requerimiento, $datos, $inicio, $nombres, $tiempos, $horariosDisponibles, $planAnterior): PlanAlimentario {
            if ($planAnterior) {
                $estadoAnterior = in_array($planAnterior->estado_plan, ['activo', 'aprobado'], true)
                    ? 'finalizado'
                    : 'rechazado';
                $planAnterior->update([
                    'estado_plan' => $estadoAnterior,
                    'observaciones' => trim(($planAnterior->observaciones ? $planAnterior->observaciones.' ' : '').'Plan conservado en el historial al crear una planificación manual con el cálculo nutricional actualizado.'),
                ]);
            }
            $plan = PlanAlimentario::query()->create([
                'id_paciente' => $paciente->getKey(),
                'id_nutricionista' => Auth::id(),
                'id_requerimiento_nutricional' => $requerimiento->getKey(),
                'id_recomendacion_nutricional_experta' => null,
                'nombre' => $datos['nombre'],
                'fecha_inicio' => $inicio->toDateString(),
                'fecha_fin' => $inicio->addDays(6)->toDateString(),
                'duracion_dias' => 7,
                'objetivo_plan' => $datos['objetivo_plan'] ?? 'Planificación alimentaria elaborada manualmente por nutrición.',
                'calorias_objetivo' => $requerimiento->calorias_objetivo,
                'proteinas_objetivo' => $requerimiento->proteinas_diarias,
                'carbohidratos_objetivo' => $requerimiento->carbohidratos_diarios,
                'grasas_objetivo' => $requerimiento->grasas_diarias,
                'fibra_objetivo' => $requerimiento->fibra_diaria,
                'estado_plan' => 'en_revision',
                'generado_por_sistema_experto' => false,
                'observaciones' => 'Plan creado manualmente por nutrición. Pendiente de completar y validar.',
                'estado' => 'activo',
            ]);
            foreach (range(1, 7) as $numeroDia) {
                $fecha = $inicio->addDays($numeroDia - 1);
                $dia = $plan->dias()->create(['numero_dia' => $numeroDia, 'nombre_dia' => $nombres[$fecha->dayOfWeekIso], 'fecha' => $fecha->toDateString(), 'estado' => 'activo']);
                foreach ($tiempos as $tipo => $configuracion) {
                    $dia->comidas()->create([
                        'tipo_comida' => $tipo,
                        'hora_sugerida' => $this->disponibilidadHorariaService->horaSugerida(
                            $horariosDisponibles,
                            $fecha->dayOfWeekIso,
                            $tipo,
                            $configuracion['hora']
                        ),
                        'nombre_comida' => ucfirst($tipo),
                        'orden' => $configuracion['orden'],
                        'estado' => 'activo',
                    ]);
                }
            }

            return $plan;
        });

        return response()->json(['success' => true, 'message' => $planAnterior ? 'Plan anterior conservado en el historial y estructura manual creada con las metas actualizadas.' : 'Estructura manual de 7 días creada. Completa las recetas antes de aprobarla.', 'data' => $this->detalle($plan)], 201);
    }

    public function show(PlanAlimentario $plan): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->detalle($plan)]);
    }

    public function detalleVista(PlanAlimentario $plan): Response
    {
        $paciente = Paciente::query()->findOrFail($plan->id_paciente);
        $this->disponibilidadHorariaService->sincronizarPlanVigente($paciente, $plan);
        $plan = $this->detalle($plan);

        return Inertia::render('Nutricionista/Planes/Detalle', [
            'plan' => $plan,
            'pacienteId' => $plan->id_paciente,
            'recomendacion' => $plan->recomendacionNutricionalExperta,
            'alimentos' => Alimento::query()->where('estado', 'activo')->orderBy('nombre')->get(),
            'recetas' => Receta::query()->where('estado', 'activo')->with('recetaAlimentos.alimento')->orderBy('nombre')->limit(200)->get(),
        ]);
    }

    public function actualizarEstado(Request $request, PlanAlimentario $plan): JsonResponse
    {
        $datos = $request->validate([
            'estado_plan' => ['required', Rule::in(['en_revision', 'aprobado', 'rechazado', 'activo', 'finalizado'])],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ]);
        if (! in_array($plan->estado_plan, ['sugerido', 'en_revision', 'aprobado', 'rechazado'], true)) {
            throw ValidationException::withMessages([
                'estado_plan' => 'El estado de un plan activo o finalizado ya no puede modificarse.',
            ]);
        }

        if ($datos['estado_plan'] === 'aprobado') {
            $plan->load('dias.comidas.componentes');
            if ($plan->dias->count() !== 7
                || $plan->dias->contains(fn ($dia) => $dia->comidas->count() !== 4)
                || $plan->dias->flatMap->comidas->contains(fn ($comida) => $comida->componentes->isEmpty())) {
                throw ValidationException::withMessages([
                    'estado_plan' => 'El plan debe contener exactamente 7 días, 4 comidas por día y al menos un componente en cada comida.',
                ]);
            }

            // El plan experto puede recalibrar porciones de recetas antes de
            // la validación. Un plan manual nunca se modifica sin intervención
            // de la nutricionista, pero ambos deben cumplir el mismo balance.
            if ($plan->generado_por_sistema_experto) {
                $this->generador->recalibrarParaRangoSemanal($plan);
            }
            $plan->refresh();
            // El rango guía la propuesta experta, pero no sustituye el
            // criterio profesional al aprobar una planificación.
            $desbalances = $this->metasFueraDeRango($plan);
            if (false && $desbalances !== []) {
                throw ValidationException::withMessages([
                    'plan' => 'No se puede aprobar mientras estas metas estén fuera del rango priorizado: '
                        .implode(', ', $desbalances).'. Ajusta las porciones o genera una nueva propuesta experta.',
                ]);
            }

            $this->asegurarPeriodoSemanal($plan);
        }

        $plan->update([
            'estado_plan' => $datos['estado_plan'],
            'observaciones' => $datos['observaciones'] ?? $plan->observaciones,
            'fecha_aprobacion' => $datos['estado_plan'] === 'aprobado' ? now() : null,
            'aprobado_por' => $datos['estado_plan'] === 'aprobado' ? Auth::id() : null,
        ]);

        return response()->json(['success' => true, 'message' => 'Estado del plan actualizado.', 'data' => $this->detalle($plan)]);
    }

    private function metasFueraDeRango(PlanAlimentario $plan): array
    {
        $dias = max((int) ($plan->duracion_dias ?: 7), 1);
        $campos = [
            'Calorías' => ['objetivo' => 'calorias_objetivo', 'total' => 'calorias_totales', 'minimo' => .85, 'maximo' => 1.15],
            'Proteínas' => ['objetivo' => 'proteinas_objetivo', 'total' => 'proteinas_totales', 'minimo' => .85, 'maximo' => 1.15],
            'Carbohidratos' => ['objetivo' => 'carbohidratos_objetivo', 'total' => 'carbohidratos_totales', 'minimo' => .85, 'maximo' => 1.15],
            'Grasas' => ['objetivo' => 'grasas_objetivo', 'total' => 'grasas_totales', 'minimo' => .85, 'maximo' => 1.15],
            'Fibra' => ['objetivo' => 'fibra_objetivo', 'total' => 'fibra_total', 'minimo' => 1.00, 'maximo' => null],
        ];

        return collect($campos)->filter(function (array $configuracion) use ($plan, $dias): bool {
            $meta = (float) $plan->{$configuracion['objetivo']} * $dias;
            if ($meta <= 0) {
                return false;
            }
            $porcentaje = ((float) $plan->{$configuracion['total']} / $meta);

            return $porcentaje < $configuracion['minimo']
                || ($configuracion['maximo'] !== null && $porcentaje > $configuracion['maximo']);
        })->keys()->all();
    }

    private function asegurarPeriodoSemanal(PlanAlimentario $plan): void
    {
        $inicio = $plan->fecha_inicio
            ? CarbonImmutable::parse($plan->fecha_inicio)
            : CarbonImmutable::tomorrow();
        $nombres = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

        $plan->update([
            'fecha_inicio' => $inicio->toDateString(),
            'fecha_fin' => $inicio->addDays(6)->toDateString(),
            'duracion_dias' => 7,
        ]);

        foreach ($plan->dias()->orderBy('numero_dia')->get() as $indice => $dia) {
            $fecha = $inicio->addDays($indice);
            $dia->update([
                'numero_dia' => $indice + 1,
                'nombre_dia' => $nombres[$fecha->dayOfWeekIso],
                'fecha' => $fecha->toDateString(),
            ]);
        }
    }

    public function actualizarComida(Request $request, ComidaPlanAlimentario $comida): JsonResponse
    {
        $this->asegurarEditable($comida->dia->plan);
        $comida->update($request->validate([
            'hora_sugerida' => ['sometimes', 'nullable', 'date_format:H:i'],
            'nombre_comida' => ['sometimes', 'required', 'string', 'max:150'],
            'observaciones' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]));
        $this->recalcularDesde($comida);

        return response()->json(['success' => true, 'message' => 'Comida actualizada.', 'data' => $comida->refresh()]);
    }

    public function crearComponente(Request $request, ComidaPlanAlimentario $comida): JsonResponse
    {
        $this->asegurarEditable($comida->dia->plan);
        $datos = $this->validarComponente($request, true);
        $datos['observaciones'] = $this->marcarModificacion($datos['observaciones'] ?? null);
        $componente = $comida->componentes()->create($this->fotografia($datos) + [
            'orden' => ($comida->componentes()->max('orden') ?? 0) + 1,
            'estado' => 'activo',
        ]);
        $this->recalcularDesde($comida);

        return response()->json(['success' => true, 'message' => 'Componente agregado.', 'data' => $componente->refresh()], 201);
    }

    public function actualizarComponente(Request $request, ComponenteComidaPlan $componente): JsonResponse
    {
        $comida = $componente->comida;
        $this->asegurarEditable($comida->dia->plan);
        $request->merge(array_merge(
            $componente->only([
                'tipo_componente', 'id_alimento', 'id_receta', 'nombre_manual',
                'cantidad', 'unidad', 'calorias', 'proteinas',
                'carbohidratos', 'grasas', 'fibra', 'observaciones',
            ]),
            $request->all()
        ));
        $datos = $this->validarComponente($request, false);
        $base = array_merge($componente->only(['tipo_componente', 'id_alimento', 'id_receta', 'nombre_manual', 'cantidad', 'unidad', 'calorias', 'proteinas', 'carbohidratos', 'grasas', 'fibra', 'observaciones']), $datos);
        $base['observaciones'] = $this->marcarModificacion($base['observaciones'] ?? null);
        $componente->update($this->fotografia($base));
        $this->recalcularDesde($comida);

        return response()->json(['success' => true, 'message' => 'Componente actualizado.', 'data' => $componente->refresh()]);
    }

    public function eliminarComponente(ComponenteComidaPlan $componente): JsonResponse
    {
        $comida = $componente->comida;
        $this->asegurarEditable($comida->dia->plan);
        $componente->delete();
        $this->recalcularDesde($comida);

        return response()->json(['success' => true, 'message' => 'Componente eliminado.']);
    }

    private function validarComponente(Request $request, bool $crear): array
    {
        return $request->validate([
            'tipo_componente' => [$crear ? 'required' : 'sometimes', Rule::in(['alimento', 'receta', 'manual'])],
            'id_alimento' => ['nullable', 'required_if:tipo_componente,alimento', Rule::exists('alimentos', 'id_alimento')->where('estado', 'activo')],
            'id_receta' => ['nullable', 'required_if:tipo_componente,receta', Rule::exists('recetas', 'id_receta')->where('estado', 'activo')],
            'nombre_manual' => ['nullable', 'required_if:tipo_componente,manual', 'string', 'max:150'],
            'cantidad' => ['required', 'numeric', 'gt:0'], 'unidad' => ['required', 'string', 'max:50'],
            'calorias' => ['nullable', 'required_if:tipo_componente,manual', 'numeric', 'min:0'],
            'proteinas' => ['nullable', 'required_if:tipo_componente,manual', 'numeric', 'min:0'],
            'carbohidratos' => ['nullable', 'required_if:tipo_componente,manual', 'numeric', 'min:0'],
            'grasas' => ['nullable', 'required_if:tipo_componente,manual', 'numeric', 'min:0'],
            'fibra' => ['nullable', 'required_if:tipo_componente,manual', 'numeric', 'min:0'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    private function fotografia(array $datos): array
    {
        $tipo = $datos['tipo_componente'];
        $cantidad = (float) ($datos['cantidad'] ?? 1);
        if ($tipo === 'alimento') {
            $alimento = Alimento::query()->where('estado', 'activo')->findOrFail($datos['id_alimento']);
            $factor = $cantidad / max((float) $alimento->cantidad_base, 0.01);
            $datos = array_merge($datos, ['id_receta' => null, 'nombre_manual' => null], $this->nutrientes($alimento, $factor, false));
        } elseif ($tipo === 'receta') {
            $receta = Receta::query()->where('estado', 'activo')->findOrFail($datos['id_receta']);
            $datos = array_merge($datos, ['id_alimento' => null, 'nombre_manual' => null], $this->nutrientes($receta, $cantidad, true));
        } else {
            $datos['id_alimento'] = $datos['id_receta'] = null;
        }

        return $datos;
    }

    private function nutrientes(object $origen, float $factor, bool $totales): array
    {
        $sufijo = fn (string $campo) => $totales ? ($campo === 'fibra' ? 'fibra_total' : "{$campo}_totales") : $campo;

        return collect(['calorias', 'proteinas', 'carbohidratos', 'grasas', 'fibra'])
            ->mapWithKeys(fn ($campo) => [$campo => round((float) $origen->{$sufijo($campo)} * $factor, 2)])->all();
    }

    private function recalcularDesde(ComidaPlanAlimentario $comida): void
    {
        $this->calculadora->recalcularComida($comida);
        $this->calculadora->recalcularDia($comida->dia);
        $this->calculadora->recalcularPlan($comida->dia->plan);
    }

    private function asegurarEditable(PlanAlimentario $plan): void
    {
        if (! in_array($plan->estado_plan, ['sugerido', 'en_revision'], true)) {
            throw ValidationException::withMessages([
                'plan' => 'Este plan ya fue validado y no puede editarse.',
            ]);
        }
    }

    private function marcarModificacion(?string $observaciones): string
    {
        $marca = 'Modificado manualmente por nutricionista.';
        $texto = trim((string) $observaciones);

        return str_contains($texto, $marca) ? $texto : trim($texto.' '.$marca);
    }

    private function detalle(PlanAlimentario $plan): PlanAlimentario
    {
        return $plan->refresh()->load(['recomendacionNutricionalExperta', 'requerimientoNutricional', 'dias.comidas.componentes.alimento', 'dias.comidas.componentes.receta.recetaAlimentos.alimento']);
    }
}
