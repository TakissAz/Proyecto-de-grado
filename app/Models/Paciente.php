<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Paciente extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $primaryKey = 'id_paciente';

    /**
     * Indica a Laravel qué columna usar para el route model binding.
     * Necesario porque el PK no es 'id' sino 'id_paciente'.
     */
    public function getRouteKeyName(): string
    {
        return 'id_paciente';
    }

    protected $fillable = [
        'user_id',
        'creado_por',
        'actualizado_por',
        'origen_registro',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'ci',
        'fecha_nacimiento',
        'sexo',
        'telefono',
        'direccion',
        'ocupacion',
        'estado_civil',
        'fecha_registro',
        'estado',
        'observaciones',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'fecha_registro' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creadoPorUsuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function actualizadoPorUsuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actualizado_por');
    }

    protected static function booted(): void
    {
        static::creating(function (Paciente $paciente): void {
            $actor = Auth::user();

            if ($actor) {
                $paciente->creado_por ??= $actor->getKey();
                $paciente->actualizado_por ??= $actor->getKey();
                $paciente->origen_registro = self::origenDelActor($actor);
            } else {
                $paciente->origen_registro ??= 'sistema';
            }
        });

        static::updating(function (Paciente $paciente): void {
            if ($actor = Auth::user()) {
                $paciente->actualizado_por = $actor->getKey();
            }
        });
    }

    private static function origenDelActor(User $actor): string
    {
        foreach (['nutricionista', 'endocrinologo', 'administrador', 'paciente'] as $rol) {
            if ($actor->tieneRol($rol)) {
                return $rol;
            }
        }

        return 'sistema';
    }

    public function consultasEndocrinologicas()
    {
        return $this->hasMany(ConsultaEndocrinologica::class, 'id_paciente', 'id_paciente');
    }

    public function historiaMenstrual()
    {
        return $this->hasMany(HistoriaMenstrual::class, 'id_paciente', 'id_paciente');
    }

    public function historiaHiperandrogenica()
    {
        return $this->hasMany(HistoriaHiperandrogenica::class, 'id_paciente', 'id_paciente');
    }

    public function antecedentesEndocrinoMetabolicos()
    {
        return $this->hasMany(AntecedenteEndocrinoMetabolico::class, 'id_paciente', 'id_paciente');
    }

    public function evaluacionesFisicasEndocrinas()
    {
        return $this->hasMany(EvaluacionFisicaEndocrina::class, 'id_paciente', 'id_paciente');
    }

    public function resultadosPerfilAndrogenico()
    {
        return $this->hasMany(ResultadoPerfilAndrogenico::class, 'id_paciente', 'id_paciente');
    }

    public function resultadosPerfilGonadotropo()
    {
        return $this->hasMany(ResultadoPerfilGonadotropo::class, 'id_paciente', 'id_paciente');
    }

    public function resultadosDiferencialesEndocrinos()
    {
        return $this->hasMany(ResultadoDiferencialEndocrino::class, 'id_paciente', 'id_paciente');
    }

    public function resultadosGlucosaInsulina()
    {
        return $this->hasMany(ResultadoGlucosaInsulina::class, 'id_paciente', 'id_paciente');
    }

    public function resultadosPerfilLipidico()
    {
        return $this->hasMany(ResultadoPerfilLipidico::class, 'id_paciente', 'id_paciente');
    }

    public function evaluacionesEcograficas()
    {
        return $this->hasMany(EvaluacionEcografica::class, 'id_paciente', 'id_paciente');
    }

    public function diagnosticosPmos()
    {
        return $this->hasMany(DiagnosticoPmos::class, 'id_paciente', 'id_paciente');
    }

    public function diagnosticosResistenciaInsulina()
    {
        return $this->hasMany(DiagnosticoResistenciaInsulina::class, 'id_paciente', 'id_paciente');
    }

    public function citas(): HasMany
    {
        return $this->hasMany(Cita::class, 'id_paciente', 'id_paciente');
    }

    public function consultasNutricionales(): HasMany
    {
        return $this->hasMany(ConsultaNutricional::class, 'id_paciente', 'id_paciente');
    }

    public function evaluacionesNutricionales(): HasMany
    {
        return $this->hasMany(EvaluacionNutricional::class, 'id_paciente', 'id_paciente');
    }

    public function seguimientosSintomas(): HasMany
    {
        return $this->hasMany(SeguimientoSintomaPaciente::class, 'id_paciente', 'id_paciente');
    }

    public function habitosAlimentarios(): HasMany
    {
        return $this->hasMany(HabitoAlimentario::class, 'id_paciente', 'id_paciente');
    }

    public function preferenciasAlimentarias(): HasMany
    {
        return $this->hasMany(PreferenciaAlimentaria::class, 'id_paciente', 'id_paciente');
    }

    public function restriccionesAlimentarias(): HasMany
    {
        return $this->hasMany(RestriccionAlimentaria::class, 'id_paciente', 'id_paciente');
    }

    public function objetivosNutricionales(): HasMany
    {
        return $this->hasMany(ObjetivoNutricional::class, 'id_paciente', 'id_paciente');
    }

    public function requerimientosNutricionales(): HasMany
    {
        return $this->hasMany(RequerimientoNutricional::class, 'id_paciente', 'id_paciente');
    }

    public function recomendacionesNutricionalesExpertas(): HasMany
    {
        return $this->hasMany(
            RecomendacionNutricionalExperta::class,
            'id_paciente',
            'id_paciente'
        );
    }

    public function planesAlimentarios(): HasMany
    {
        return $this->hasMany(PlanAlimentario::class, 'id_paciente', 'id_paciente');
    }

    public function disponibilidadesHorariasComidas(): HasMany
    {
        return $this->hasMany(DisponibilidadHorariaComida::class, 'id_paciente', 'id_paciente');
    }

    public function derivacionesNutricionales(): HasMany
    {
        return $this->hasMany(DerivacionNutricional::class, 'id_paciente', 'id_paciente');
    }

    public function seguimientosComidas(): HasMany
    {
        return $this->hasMany(SeguimientoComida::class, 'id_paciente', 'id_paciente');
    }

    public function retroalimentacionesPaciente(): HasMany
    {
        return $this->hasMany(RetroalimentacionPaciente::class, 'id_paciente', 'id_paciente');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('pacientes')
            ->logOnly([
                'user_id',
                'creado_por',
                'actualizado_por',
                'origen_registro',
                'nombres',
                'apellido_paterno',
                'apellido_materno',
                'ci',
                'fecha_nacimiento',
                'sexo',
                'telefono',
                'direccion',
                'ocupacion',
                'estado_civil',
                'fecha_registro',
                'estado',
                'observaciones',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
