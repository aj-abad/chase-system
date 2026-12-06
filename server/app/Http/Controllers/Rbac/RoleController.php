<?php

namespace App\Http\Controllers\Rbac;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    /** All roles with their granted permission keys (superadmin => ['*']). */
    public function index(): JsonResponse
    {
        $roles = Role::with('permissions:id,key')
            ->withCount('users')
            ->orderBy('display_order')
            ->get()
            ->map(fn (Role $r) => [
                'id' => $r->id,
                'code' => $r->code,
                'name' => $r->name,
                'is_superadmin' => $r->is_superadmin,
                'users_count' => $r->users_count,
                'permissions' => $r->is_superadmin ? ['*'] : $r->permissions->pluck('key')->all(),
            ]);

        return response()->json($roles);
    }

    /** Replace a role's permission matrix with the given keys. */
    public function updatePermissions(Request $request, Role $role): JsonResponse
    {
        abort_if($role->is_superadmin, 422, 'Superadmin roles have implicit full access and cannot be edited.');

        $data = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', 'exists:permissions,key'],
        ]);

        $ids = Permission::whereIn('key', $data['permissions'])->pluck('id');
        $role->permissions()->sync($ids);

        return response()->json(['permissions' => $role->permissions()->pluck('key')->values()]);
    }

    /** The permission catalog grouped by tab -> resource -> actions, for the matrix editor. */
    public function catalog(): JsonResponse
    {
        $grouped = [];
        foreach (Permission::orderBy('group')->orderBy('resource')->orderBy('id')->get() as $p) {
            $grouped[$p->group][$p->resource][] = $p->action;
        }

        $groups = [];
        foreach ($grouped as $group => $resources) {
            $rows = [];
            foreach ($resources as $resource => $actions) {
                $rows[] = ['resource' => $resource, 'actions' => $actions];
            }
            $groups[] = ['group' => $group, 'resources' => $rows];
        }

        return response()->json([
            'groups' => $groups,
            'actions' => $this->actionOrder(),
        ]);
    }

    /** Canonical column order for the matrix editor (legacy columns first). */
    private function actionOrder(): array
    {
        return [
            'view', 'create', 'edit', 'delete', 'print', 'post', 'unpost', 'cancel',
            'scan', 'claim', 'release', 'complete', 'fill', 'surrender', 'pay',
            'deposit', 'clear', 'bounce', 'replace', 'reprint',
            'ingest', 'reprocess', 'resolve', 'link', 'download',
        ];
    }
}
