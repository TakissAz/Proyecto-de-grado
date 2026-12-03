<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class DisponibilidadHorariaComida extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'disponibilidades_horarias_comidas';

    protected $primaryKey = 'id_disponibilidad_horaria_comida';

    protected $fillable = [
        'id_paciente', 'dia_semana', 'tipo_comida', 'hora_desde', 'hora_hasta',
        'observaciones', 'actualizado_por', 'actualizado_por_rol', 'estado',
    ];

    protected $casts = [
        'dia_semana' => 'integer',
        'estado' => 'boolean',
    ];

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class, 'id_paciente', 'id_paciente');
    }

    public function usuarioActualizacion(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actualizado_por');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('disponibilidades_horarias_comidas')
            ->logOnly($this->fillable)
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
