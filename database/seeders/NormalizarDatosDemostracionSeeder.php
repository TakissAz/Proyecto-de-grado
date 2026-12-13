<?php

namespace Database\Seeders;

use App\Models\Paciente;
use App\Models\PreferenciaAlimentaria;
use App\Models\RestriccionAlimentaria;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NormalizarDatosDemostracionSeeder extends Seeder
{
    /**
     * Sustituye únicamente valores de relleno detectados en la demostración.
     * Es idempotente para poder ejecutarse sobre una base ya preparada.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            PreferenciaAlimentaria::query()
                ->where('sabores_preferidos', 'like', '%gtgtgtgt%')
                ->get()
                ->each(function (PreferenciaAlimentaria $preferencia): void {
                    $preferencia->forceFill([
                        'sabores_preferidos' => trim(str_ireplace('gtgtgtgt', '', (string) $preferencia->sabores_preferidos), " ,;"),
                    ])->saveQuietly();
                });

            PreferenciaAlimentaria::query()
                ->where('alimentos_no_preferidos', 'trigo, mani, jd')
                ->update(['alimentos_no_preferidos' => 'trigo, maní']);

            RestriccionAlimentaria::query()
                ->where('alergias', 'ffrfg, gregre')
                ->where('intolerancias', 'ggt')
                ->where('alimentos_restringidos', 'gtgtr')
                ->where('alimentos_no_tolerados', 'tgtrg')
                ->where('alimentos_rechazados', 'gtgtr')
                ->update([
                    'alergias' => null,
                    'intolerancias' => null,
                    'alimentos_restringidos' => null,
                    'alimentos_no_tolerados' => null,
                    'alimentos_rechazados' => null,
                    'observaciones' => null,
                ]);

            $mariana = User::query()
                ->where('email', 'mariana.fernandez70@gmail.com')
                ->where('name', 'Mariana Fernándezz Paredes')
                ->first();

            if ($mariana) {
                $mariana->forceFill(['name' => 'Mariana Fernández Paredes'])->saveQuietly();
                Paciente::query()
                    ->where('user_id', $mariana->getKey())
                    ->where('apellido_paterno', 'Fernándezz')
                    ->update(['apellido_paterno' => 'Fernández']);
            }

            $pacienteRelleno = User::query()
                ->where('email', 'bb@gmail.com')
                ->where('name', 'ccd dcdc cdscdc')
                ->first();

            if ($pacienteRelleno?->paciente) {
                $pacienteRelleno->forceFill([
                    'name' => 'Paola Arce Villarroel',
                    'email' => 'paola.arce.villarroel@gmail.com',
                ])->saveQuietly();

                $pacienteRelleno->paciente->forceFill([
                    'nombres' => 'Paola',
                    'apellido_paterno' => 'Arce',
                    'apellido_materno' => 'Villarroel',
                    'ci' => '6728415',
                    'telefono' => '72163849',
                    'direccion' => 'Cochabamba, Bolivia',
                    'ocupacion' => 'Auxiliar administrativa',
                    'estado_civil' => 'soltera',
                ])->saveQuietly();
            }

            User::query()
                ->where('email', 'az@gmail.com')
                ->where('name', 'www')
                ->update([
                    'name' => 'Lic. Diego Cárdenas',
                    'email' => 'diego.cardenas@gmail.com',
                ]);
        });

        $this->command?->info('Datos demostrativos de relleno normalizados.');
    }
}
