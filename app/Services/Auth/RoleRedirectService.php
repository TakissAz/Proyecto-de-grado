<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Http\Request;

class RoleRedirectService
{
    public function destinoTrasAutenticacion(User $user, Request $request): string
    {
        $destinoPretendido = $request->session()->pull('url.intended');

        if (! is_string($destinoPretendido) || trim($destinoPretendido) === '') {
            return route('dashboard', absolute: false);
        }

        $rutaLocal = $this->normalizarRutaLocal($destinoPretendido);

        return $this->usuarioPuedeVisitar($user, $rutaLocal)
            ? $rutaLocal
            : route('dashboard', absolute: false);
    }

    private function normalizarRutaLocal(string $destino): string
    {
        $ruta = parse_url($destino, PHP_URL_PATH);
        $consulta = parse_url($destino, PHP_URL_QUERY);

        $ruta = is_string($ruta) && $ruta !== '' ? '/'.ltrim($ruta, '/') : '/dashboard';

        return is_string($consulta) && $consulta !== ''
            ? $ruta.'?'.$consulta
            : $ruta;
    }

    private function usuarioPuedeVisitar(User $user, string $destino): bool
    {
        $ruta = (string) parse_url($destino, PHP_URL_PATH);

        if (in_array($ruta, ['/dashboard', '/profile', '/notificaciones'], true)) {
            return true;
        }

        $prefijosPermitidos = collect($user->roles()->pluck('nombre'))
            ->map(fn (string $rol) => match ($rol) {
                'administrador', 'superadministrador' => '/admin',
                'endocrinologo' => '/endocrinologo',
                'nutricionista' => '/nutricionista',
                'paciente' => '/paciente',
                default => null,
            })
            ->filter()
            ->unique();

        return $prefijosPermitidos->contains(
            fn (string $prefijo) => $ruta === $prefijo || str_starts_with($ruta, $prefijo.'/')
        );
    }
}
