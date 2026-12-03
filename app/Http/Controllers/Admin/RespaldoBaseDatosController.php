<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RespaldoBaseDatos;
use App\Services\Admin\RespaldoBaseDatosService;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

class RespaldoBaseDatosController extends Controller
{
    public function index(): Response
    {
        $respaldos = RespaldoBaseDatos::query()
            ->with('generadoPor:id,name')
            ->latest('ejecutado_en')
            ->limit(12)
            ->get()
            ->map(fn (RespaldoBaseDatos $respaldo) => [
                'id_respaldo' => $respaldo->getKey(),
                'archivo' => $respaldo->archivo,
                'tipo' => $respaldo->tipo,
                'estado' => $respaldo->estado,
                'tamano' => $respaldo->tamano_bytes ? $this->tamanoLegible($respaldo->tamano_bytes) : '—',
                'ejecutado_en' => $respaldo->ejecutado_en?->copy()->timezone('America/La_Paz')->format('d/m/Y H:i'),
                'generado_por' => $respaldo->generadoPor?->name,
                'detalle_error' => $respaldo->detalle_error,
                'disponible' => $respaldo->estado === 'exitoso' && $respaldo->ruta && file_exists($respaldo->ruta),
            ]);

        return Inertia::render('Admin/BaseDatos/Index', [
            'motor' => config('database.connections.'.config('database.default').'.driver'),
            'baseDatos' => config('database.connections.'.config('database.default').'.database'),
            'respaldos' => $respaldos,
            'ultimoAutomatico' => $respaldos->first(fn (array $respaldo) => $respaldo['tipo'] === 'automatico'),
        ]);
    }

    public function descargar(RespaldoBaseDatosService $respaldos): BinaryFileResponse|RedirectResponse
    {
        try {
            $respaldo = $respaldos->generar('manual', auth()->user());
        } catch (RuntimeException $e) {
            return redirect()->route('admin.base-datos.index')->with('error', $e->getMessage());
        }

        activity('respaldos_base_datos')
            ->causedBy(auth()->user())
            ->withProperties(['archivo' => $respaldo->archivo, 'tipo' => 'manual'])
            ->log('El administrador descargó un respaldo de la base de datos.');

        return response()->download($respaldo->ruta, $respaldo->archivo, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function descargarArchivo(RespaldoBaseDatos $respaldo): BinaryFileResponse|RedirectResponse
    {
        if ($respaldo->estado !== 'exitoso' || ! $respaldo->ruta || ! file_exists($respaldo->ruta)) {
            return redirect()->route('admin.base-datos.index')->with('error', 'El archivo de respaldo ya no está disponible.');
        }

        return response()->download($respaldo->ruta, $respaldo->archivo, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function tamanoLegible(int $bytes): string
    {
        foreach (['B', 'KB', 'MB', 'GB'] as $unidad) {
            if ($bytes < 1024 || $unidad === 'GB') return number_format($bytes, $unidad === 'B' ? 0 : 1) . ' ' . $unidad;
            $bytes /= 1024;
        }

        return $bytes . ' B';
    }
}
