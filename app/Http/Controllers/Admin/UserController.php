<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Admin\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(
        private readonly UserService $userService
    ) {
    }

    public function index(Request $request): Response
    {
        $this->ensureAdministrator();

        $users = $this->userService->listar(
            $request->only(['buscar', 'estado', 'rol'])
        );

        return Inertia::render('Admin/Users/Index', [
            'users' => UserResource::collection($users),
            'roles' => $this->userService->rolesActivos(),
            'filters' => [
                'buscar' => $request->input('buscar', ''),
                'estado' => $request->input('estado', ''),
                'rol' => $request->input('rol', ''),
            ],
            'abrirNuevo' => $request->boolean('nuevo'),
        ]);
    }

    public function create(): RedirectResponse
    {
        $this->ensureAdministrator();

        return redirect()->route('admin.users.index', ['nuevo' => 1]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->ensureAdministrator();

        $this->userService->crear($request->validated());

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Usuario creado correctamente.');
    }

    public function edit(User $user): Response
    {
        $this->ensureAdministrator();

        $user->load('roles');

        return Inertia::render('Admin/Users/Edit', [
            'user' => new UserResource($user),
            'roles' => $this->userService->rolesActivos(),
            'estados' => [
                'activo',
                'inactivo',
                'bloqueado',
            ],
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->ensureAdministrator();

        $this->userService->actualizar($user, $request->validated());

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Usuario actualizado correctamente.');
    }

    public function activar(User $user): RedirectResponse
    {
        $this->ensureAdministrator();

        $this->userService->cambiarEstado($user, 'activo');

        return back();
    }

    public function inactivar(User $user): RedirectResponse
    {
        $this->ensureAdministrator();

        $this->userService->cambiarEstado($user, 'inactivo');

        return back();
    }

    public function bloquear(User $user): RedirectResponse
    {
        $this->ensureAdministrator();

        $this->userService->cambiarEstado($user, 'bloqueado');

        return back();
    }

    private function ensureAdministrator(): void
    {
        $user = Auth::user();

        abort_unless($user !== null && $user->tieneRol('administrador'), 403, 'No tienes permiso para acceder a este módulo.');
    }
}
