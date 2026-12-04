<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController
{
    public function __construct(
        private readonly UserService $userService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.users.index', [
            'users' => $this->userService->paginate(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.create', [
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{name: string, email: string, password: string, role: string} $data */
        $data = $request->validated();

        $this->userService->create($data, $actor, $request->ip());

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Usuario creado correctamente.');
    }

    public function edit(User $usuario): View
    {
        Gate::authorize('update', $usuario);

        return view('admin.users.edit', [
            'targetUser' => $usuario,
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $usuario): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{name: string, email: string, role: string, password?: string|null} $data */
        $data = $request->validated();

        $this->userService->update($usuario, $data, $actor, $request->ip());

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Usuario actualizado correctamente.');
    }

    public function toggleActive(Request $request, User $usuario): RedirectResponse
    {
        Gate::authorize('toggleActive', $usuario);

        /** @var User $actor */
        $actor = $request->user();

        $updated = $this->userService->toggleActive($usuario, $actor, $request->ip());

        $message = $updated->is_active
            ? 'Usuario activado correctamente.'
            : 'Usuario desactivado correctamente.';

        return redirect()
            ->route('admin.users.index')
            ->with('status', $message);
    }
}
