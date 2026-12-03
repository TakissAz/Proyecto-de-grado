<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RespaldoBaseDatos extends Model
{
    use HasFactory;

    protected $table = 'respaldos_base_datos';
    protected $primaryKey = 'id_respaldo';

    protected $fillable = [
        'archivo', 'ruta', 'tipo', 'estado', 'tamano_bytes', 'detalle_error', 'generado_por', 'ejecutado_en',
    ];

    protected $casts = [
        'ejecutado_en' => 'datetime',
        'tamano_bytes' => 'integer',
    ];

    public function generadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generado_por');
    }
}
