<?php

namespace App\Http\Controllers\Paciente;

use App\Http\Controllers\Controller;
use App\Services\Paciente\ListaComprasPacienteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class ListaComprasPacientePdfController extends Controller
{
    public function __invoke(Request $request, ListaComprasPacienteService $listaCompras): Response|RedirectResponse
    {
        $paciente = $request->user()->paciente()->first();
        if (! $paciente) {
            return redirect()->route('paciente.lista-compras')->with('error', 'No se encontró un perfil de paciente asociado a tu cuenta.');
        }

        $hoy = Carbon::today('America/La_Paz');
        $plan = $paciente->planesAlimentarios()
            ->whereIn('estado_plan', ['activo', 'aprobado'])
            ->whereDate('fecha_inicio', '<=', $hoy->copy()->addDay())
            ->whereDate('fecha_fin', '>=', $hoy)
            ->orderByRaw("CASE WHEN estado_plan = 'activo' THEN 0 ELSE 1 END")
            ->latest('id_plan_alimentario')
            ->with(['paciente.user', 'nutricionista', 'dias.comidas.componentes.alimento', 'dias.comidas.componentes.receta.recetaAlimentos.alimento'])
            ->first();

        if (! $plan) {
            return redirect()->route('paciente.lista-compras')->with('error', 'No tienes una lista de compras disponible para hoy ni para mañana.');
        }

        return Pdf::loadView('pdf.paciente.lista-compras', [
            'paciente' => $paciente,
            'plan' => $plan,
            'listaCompras' => $listaCompras->generarParaPlan($plan),
            'fechaDescarga' => Carbon::now('America/La_Paz'),
        ])->setPaper('a4')->stream('mi-lista-de-compras.pdf');
    }
}
