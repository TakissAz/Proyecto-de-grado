<?php

namespace App\Http\Controllers\Nutricionista;

use App\Http\Controllers\Controller;
use App\Http\Requests\Nutricion\GuardarDisponibilidadHorariaRequest;
use App\Models\Paciente;
use App\Services\Nutricion\DisponibilidadHorariaPacienteService;
use Illuminate\Http\RedirectResponse;

class DisponibilidadHorariaController extends Controller
{
    public function update(
        GuardarDisponibilidadHorariaRequest $request,
        Paciente $paciente,
        DisponibilidadHorariaPacienteService $service
    ): RedirectResponse {
        $resultado = $service->guardar($paciente, $request->user(), $request->validated('horarios'));
        $mensaje = 'Disponibilidad semanal registrada por nutrición.';
        if ($resultado['planes_vigentes_actualizados'] > 0) {
            $mensaje .= ' Los horarios de los planes vigentes también fueron actualizados.';
        }

        return back()->with('success', $mensaje);
    }
}
