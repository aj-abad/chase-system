<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::query()->with('role:id,code,name')->orderBy('name');

        if ($search = $request->query('search')) {
            $query->where(fn ($w) => $w
                ->where('name', 'ilike', "%{$search}%")
                ->orWhere('code', 'ilike', "%{$search}%"));
        }

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->integer('role_id'));
        }

        if ($request->query('is_active') !== null && $request->query('is_active') !== '') {
            $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        return response()->json($query->paginate($request->integer('per_page', 25)));
    }

    public function show(User $user): JsonResponse
    {
        $user->load('role:id,code,name', 'permissionOverrides:id,key');

        return response()->json([
            'user' => $user,
            'overrides' => $user->permissionOverrides->map(fn (Permission $p) => [
                'key' => $p->key,
                'granted' => (bool) $p->pivot->granted,
            ])->values(),
            'abilities' => $user->abilities(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('users', 'code')],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', Rule::unique('users', 'email')],
            'role_id' => ['nullable', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:6'],
            'is_active' => ['boolean'],
        ]);

        $user = User::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'email' => $data['email'] ?? strtolower(preg_replace('/[^a-z0-9]/i', '', $data['code'])).'@chase.inc',
            'role_id' => $data['role_id'] ?? null,
            'password' => Hash::make($data['password']),
            'must_change_password' => true,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return response()->json($user->load('role:id,code,name'), 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['nullable', 'exists:roles,id'],
            'is_active' => ['boolean'],
        ]);

        $user->update($data);

        return response()->json($user->load('role:id,code,name'));
    }

    /** Admin sets a (temporary) password; the user must change it on next login. */
    public function setPassword(Request $request, User $user): JsonResponse
    {
        $data = $request->validate(['password' => ['required', 'string', 'min:6']]);

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'must_change_password' => true,
        ])->save();

        return response()->json(['message' => 'Password set. The user must change it on next login.']);
    }

    /** Replace the user's per-user permission overrides (grants + denies). */
    public function updatePermissions(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'overrides' => ['present', 'array'],
            'overrides.*.key' => ['required', 'string', 'exists:permissions,key'],
            'overrides.*.granted' => ['required', 'boolean'],
        ]);

        $ids = Permission::pluck('id', 'key');
        $sync = [];
        foreach ($data['overrides'] as $override) {
            if ($id = $ids[$override['key']] ?? null) {
                $sync[$id] = ['granted' => $override['granted']];
            }
        }

        $user->permissionOverrides()->sync($sync);
        $user->refresh();

        return response()->json(['abilities' => $user->abilities()]);
    }
}
