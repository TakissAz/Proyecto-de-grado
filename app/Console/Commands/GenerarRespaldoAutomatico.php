<?php

namespace App\Console\Commands;

use App\Services\Admin\RespaldoBaseDatosService;
use Illuminate\Console\Command;
use RuntimeException;

class GenerarRespaldoAutomatico extends Command
{
    protected $signature = 'respaldos:generar-automatico';
    protected $description = 'Genera el respaldo automático diario de la base de datos.';

    public function handle(RespaldoBaseDatosService $respaldos): int
    {
        try {
            $respaldo = $respaldos->generar('automatico');
            $this->info("Respaldo automático generado: {$respaldo->archivo}");

            return self::SUCCESS;
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }
}
