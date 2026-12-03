<?php

namespace App\Http\Controllers\Paciente;

use App\Http\Controllers\Controller;
use App\Http\Requests\Nutricion\GuardarDisponibilidadHorariaRequest;
use App\Services\Nutricion\DisponibilidadHorariaPacienteService;
use Illuminate\Http\RedirectResponse;

class DisponibilidadHorariaController extends Controller
{
    public function update(
        GuardarDisponibilidadHorariaRequest $request,
        DisponibilidadHorariaPacienteService $service
    ): RedirectResponse {
        $paciente = $request->user()->paciente;
        abort_unless($paciente, 403, 'No existe un paciente vinculado a esta cuenta.');

        $resultado = $service->guardar($paciente, $request->user(), $request->validated('horarios'));
        $mensaje = 'Tu disponibilidad semanal fue guardada correctamente.';
        if ($resultado['planes_vigentes_actualizados'] > 0) {
            $mensaje .= ' También se actualizaron los horarios de tu plan vigente.';
        }

        return back()->with('success', $mensaje);
    }
}
