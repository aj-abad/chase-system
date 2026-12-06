<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

/*
 * Convention-based authorization for the whole API surface. Derives the required
 * permission key `{resource}.{action}` from the matched route + HTTP method and
 * enforces it via User::hasPermission() (superadmin bypasses). A null key means
 * the route is intentionally open (auth utilities, reference/lookup reads).
 *
 * Policy (see config/rbac.php): all writes + lifecycle/specialized verbs are
 * gated; reads are gated except on `read_open_groups` (Maintenance masters +
 * lookups). Exact paths in `ungated` bypass entirely.
 *
 * Applied to both route files: the API group in routes/api.php and the
 * document-print group in routes/web.php (see keyForPath's `print/` branch).
 */
class AuthorizeRoute
{
    /** URI-suffix -> catalog action for custom verbs that don't match a catalog action name. */
    private const ALIASES = [
        'clear-misscans' => 'scan',
        'team-lead' => 'scan',
        'scan-session' => 'scan',
        'finish-scan' => 'scan',
        'unsurrender' => 'surrender',
        'dismiss' => 'resolve',
        'reopen' => 'resolve',
        'auto-link' => 'link',
        'supplier' => 'link',
        'returns' => 'edit',
        'tag-ar' => 'edit',
        'apply-cn' => 'edit',
        'unapply-cn' => 'edit',
        'from-wrr' => 'create',
        'from-po' => 'create',
        'from-picklist' => 'create',
        'from-transfer-out' => 'create',
    ];

    private ?array $catalog = null;

    public function handle(Request $request, Closure $next): Response
    {
        $key = $this->permissionFor($request->route(), $request->method());

        if ($key !== null) {
            abort_unless($request->user()?->hasPermission($key), 403, 'User not allowed!');
        }

        return $next($request);
    }

    /** The permission key a route requires, or null if it is intentionally open. */
    public function permissionFor(?Route $route, string $method): ?string
    {
        if (! $route) {
            return null;
        }

        return $this->keyForPath(preg_replace('#^api/#', '', $route->uri()), $method);
    }

    /** Core resolver over a URI path (without the `api/` prefix) + HTTP method. */
    public function keyForPath(string $path, string $method): ?string
    {
        if (in_array($path, config('rbac.ungated', []), true)) {
            return null;
        }

        $segments = array_values(array_filter(explode('/', $path), fn ($s) => $s !== ''));
        if ($segments === []) {
            return null;
        }

        // Document printing lives on the web routes as `print/{resource}/{id}`
        // (a raw window.open, so it cannot carry the API's headers). The
        // resource is the SECOND segment there, and the action is always
        // `print` regardless of method — without this the whole print surface
        // resolves to the uncataloged resource "print" and gates on nothing.
        if ($segments[0] === 'print' && count($segments) >= 2) {
            $resource = $segments[1];

            return $this->has("{$resource}.print") ? "{$resource}.print" : null;
        }

        $resource = $segments[0];
        $group = config("rbac.resources.{$resource}.group");
        $isRead = in_array($method, ['GET', 'HEAD'], true);

        // Uncataloged resource, or a read on a read-open (Maintenance) resource -> open.
        if ($isRead && ($group === null || in_array($group, config('rbac.read_open_groups', []), true))) {
            return null;
        }
        if ($group === null) {
            return null; // uncataloged write route (auth utility etc.) -> open
        }

        $last = end($segments);

        if ($last === 'audit-trails') {
            return $this->has('audit-trails.view') ? 'audit-trails.view' : "{$resource}.view";
        }

        // A trailing verb word (not a {param}, not the resource itself) -> specialized action.
        if (! str_starts_with($last, '{') && count($segments) >= 2 && $last !== $resource) {
            $action = self::ALIASES[$last] ?? $last;
            if ($this->has("{$resource}.{$action}")) {
                return "{$resource}.{$action}";
            }
        }

        // CRUD fallback by HTTP method.
        $action = match ($method) {
            'POST' => 'create',
            'PUT', 'PATCH' => 'edit',
            'DELETE' => 'delete',
            default => 'view',
        };

        return $this->has("{$resource}.{$action}") ? "{$resource}.{$action}" : null;
    }

    private function has(string $key): bool
    {
        return in_array($key, $this->catalogKeys(), true);
    }

    /** All valid permission keys, derived from config (no DB hit per request). */
    private function catalogKeys(): array
    {
        if ($this->catalog !== null) {
            return $this->catalog;
        }

        $sets = config('rbac.action_sets');
        $keys = [];
        foreach (config('rbac.resources') as $resource => $def) {
            $actions = is_string($def['actions']) ? $sets[$def['actions']] : $def['actions'];
            foreach (array_unique(array_merge($actions, $def['extra'] ?? [])) as $action) {
                $keys[] = "{$resource}.{$action}";
            }
        }

        return $this->catalog = $keys;
    }
}
