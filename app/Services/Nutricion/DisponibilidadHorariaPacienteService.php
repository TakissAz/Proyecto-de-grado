<?php

namespace App\Services\Nutricion;

use App\Models\DisponibilidadHorariaComida;
use App\Models\Paciente;
use App\Models\PlanAlimentario;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DisponibilidadHorariaPacienteService
{
    public const TIPOS = ['desayuno', 'almuerzo', 'merienda', 'cena'];

    private const DIAS = [
        1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves',
        5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo',
    ];

    public function guardar(Paciente $paciente, User $usuario, array $horarios): array
    {
        $rol = $usuario->tieneRol('nutricionista') ? 'nutricionista' : 'paciente';

        $planesVigentesActualizados = DB::transaction(function () use ($paciente, $usuario, $horarios, $rol): int {
            foreach ($horarios as $horario) {
                DisponibilidadHorariaComida::query()->updateOrCreate(
                    [
                        'id_paciente' => $paciente->getKey(),
                        'dia_semana' => $horario['dia_semana'],
                        'tipo_comida' => $horario['tipo_comida'],
                    ],
                    [
                        'hora_desde' => $horario['hora_desde'],
                        'hora_hasta' => $horario['hora_hasta'],
                        'observaciones' => $horario['observaciones'] ?? null,
                        'actualizado_por' => $usuario->getKey(),
                        'actualizado_por_rol' => $rol,
                        'estado' => true,
                    ]
                );
            }

            return $this->sincronizarPlanesVigentes($paciente);
        });

        return $this->obtenerResumen($paciente) + ['planes_vigentes_actualizados' => $planesVigentesActualizados];
    }

    public function obtenerResumen(Paciente $paciente): array
    {
        $horarios = DisponibilidadHorariaComida::query()
            ->where('id_paciente', $paciente->getKey())
            ->where('estado', true)
            ->with('usuarioActualizacion:id,name')
            ->orderBy('dia_semana')
            ->orderByRaw("CASE tipo_comida WHEN 'desayuno' THEN 1 WHEN 'almuerzo' THEN 2 WHEN 'merienda' THEN 3 ELSE 4 END")
            ->get();
        $ultima = $horarios->sortByDesc('updated_at')->first();

        return [
            'completo' => $horarios->count() === 28,
            'total_registros' => $horarios->count(),
            'horarios' => $horarios->map(fn (DisponibilidadHorariaComida $horario): array => [
                'dia_semana' => $horario->dia_semana,
                'dia_nombre' => self::DIAS[$horario->dia_semana] ?? 'Día',
                'tipo_comida' => $horario->tipo_comida,
                'hora_desde' => substr((string) $horario->hora_desde, 0, 5),
                'hora_hasta' => substr((string) $horario->hora_hasta, 0, 5),
                'hora_propuesta' => substr((string) $horario->hora_desde, 0, 5),
                'observaciones' => $horario->observaciones,
            ])->values()->all(),
            'ultima_actualizacion' => $ultima?->updated_at?->toISOString(),
            'actualizado_por' => $ultima ? [
                'nombre' => $ultima->usuarioActualizacion?->name ?? 'Usuario no disponible',
                'rol' => $ultima->actualizado_por_rol,
            ] : null,
        ];
    }

    public function estaCompleta(Paciente $paciente): bool
    {
        return DisponibilidadHorariaComida::query()
            ->where('id_paciente', $paciente->getKey())
            ->where('estado', true)
            ->count() === count(self::DIAS) * count(self::TIPOS);
    }

    public function resumenVacio(): array
    {
        return [
            'completo' => false,
            'total_registros' => 0,
            'horarios' => [],
            'ultima_actualizacion' => null,
            'actualizado_por' => null,
        ];
    }

    public function mapa(Paciente $paciente): Collection
    {
        return DisponibilidadHorariaComida::query()
            ->where('id_paciente', $paciente->getKey())
            ->where('estado', true)
            ->get()
            ->keyBy(fn (DisponibilidadHorariaComida $horario): string => $horario->dia_semana.'|'.$horario->tipo_comida);
    }

    public function horaSugerida(Collection $mapa, int $diaSemana, string $tipoComida, string $predeterminada): string
    {
        /** @var DisponibilidadHorariaComida|null $horario */
        $horario = $mapa->get($diaSemana.'|'.$tipoComida);

        return $horario
            ? substr((string) $horario->hora_desde, 0, 5)
            : $predeterminada;
    }

    /**
     * Sincroniza un plan vigente puntual con la disponibilidad actual.
     * Se utiliza al abrir la planificación completa para corregir planes
     * creados antes de que la paciente registrara o ajustara sus horarios.
     */
    public function sincronizarPlanVigente(Paciente $paciente, PlanAlimentario $plan): int
    {
        if (! in_array($plan->estado_plan, ['sugerido', 'en_revision', 'aprobado', 'activo'], true)) {
            return 0;
        }

        return $this->sincronizarPlan($paciente, $plan, $this->mapa($paciente));
    }

    /**
     * Ajusta las horas de los planes que todavía están en curso.
     *
     * La disponibilidad es una preferencia operativa de la paciente, por lo que
     * debe verse en el plan vigente aunque ya haya sido aprobado. Los planes
     * finalizados, rechazados o reemplazados preservan su horario histórico.
     */
    private function sincronizarPlanesVigentes(Paciente $paciente): int
    {
        $mapa = $this->mapa($paciente);
        $actualizadas = 0;

        $planes = $paciente->planesAlimentarios()
            ->whereIn('estado_plan', ['sugerido', 'en_revision', 'aprobado', 'activo'])
            ->with('dias.comidas')
            ->get();

        foreach ($planes as $plan) {
            $actualizadas += $this->sincronizarPlan($paciente, $plan, $mapa);
        }

        return $actualizadas;
    }

    private function sincronizarPlan(Paciente $paciente, PlanAlimentario $plan, Collection $mapa): int
    {
        $plan->loadMissing('dias.comidas');
        $actualizadas = 0;

        foreach ($plan->dias as $dia) {
            $diaSemana = $dia->fecha
                ? CarbonImmutable::parse($dia->fecha)->dayOfWeekIso
                : max(1, min(7, (int) $dia->numero_dia));

            foreach ($dia->comidas as $comida) {
                $hora = $this->horaSugerida($mapa, $diaSemana, $comida->tipo_comida, substr((string) $comida->hora_sugerida, 0, 5));
                if (substr((string) $comida->hora_sugerida, 0, 5) === $hora) {
                    continue;
                }

                $comida->update(['hora_sugerida' => $hora]);
                $actualizadas++;
            }
        }

        return $actualizadas;
    }

}
