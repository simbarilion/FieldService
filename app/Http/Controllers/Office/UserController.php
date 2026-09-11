<?php

namespace App\Http\Controllers\Office;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        return view('office.users.index', [
            'users' => User::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('office.users.create', [
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $this->validated($request, creating: true);

        User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
            'phone' => $data['phone'] ?: null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('users.index');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('office.users.edit', [
            'employee' => $user,
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $this->validated($request, creating: false, ignoreUser: $user);

        if ($user->is($request->user()) && ! $request->boolean('is_active')) {
            abort(403);
        }

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'phone' => $data['phone'] ?: null,
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($data['new_password'])) {
            $payload['password'] = $data['new_password'];
        }

        $user->update($payload);

        return redirect()->route('users.edit', $user);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $creating, ?User $ignoreUser = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignoreUser)],
            'password' => $creating
                ? ['required', 'confirmed', Password::defaults()]
                : ['prohibited'],
            'new_password' => $creating
                ? ['prohibited']
                : ['nullable', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::enum(UserRole::class)],
            'phone' => ['nullable', 'string', 'max:50'],
            'is_active' => ['sometimes'],
        ]);
    }
}
