<?php

namespace App\Console\Commands\Rbac;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

/*
 * Seeds permission_role from the starter profiles in config/rbac.php. Only seeds
 * roles that currently have zero permissions (so re-runs never clobber edits made
 * via the admin UI) unless --force is passed. Superadmin roles are skipped — they
 * bypass checks and resolve to every permission. After the first seed the DB is
 * the source of truth.
 */
class SeedRolePermissions extends Command
{
    protected $signature = 'rbac:seed-profiles {--force : re-seed roles that already have permissions (overwrites their matrix)}';

    protected $description = 'Seed the starter role permission matrix (permission_role) from config/rbac.php profiles.';

    public function handle(): int
    {
        $permIds = Permission::pluck('id', 'key');          // key => id
        $resourceActions = $this->resourceActions();
        $groupResources = $this->groupResources();
        $profiles = config('rbac.profiles');

        foreach (Role::orderBy('display_order')->get() as $role) {
            if ($role->is_superadmin) {
                $this->line("  {$role->code}: superadmin — implicit full access (not seeded).");

                continue;
            }

            $existing = $role->permissions()->count();
            if ($existing > 0 && ! $this->option('force')) {
                $this->line("  {$role->code}: {$existing} permissions already set — skipped (use --force to overwrite).");

                continue;
            }

            $keys = $this->expand($profiles[$role->code] ?? [], $resourceActions, $groupResources);
            $ids = $keys->map(fn ($k) => $permIds[$k] ?? null)->filter()->values();
            $role->permissions()->sync($ids);
            $this->info("  {$role->code}: seeded {$ids->count()} permissions.");
        }

        return self::SUCCESS;
    }

    /** @return Collection<int, string> */
    private function expand(array $rules, array $resourceActions, array $groupResources)
    {
        $keys = [];
        foreach ($rules as $rule) {
            $targets = $rule['resources'] ?? [];
            foreach ($rule['groups'] ?? [] as $group) {
                $targets = array_merge($targets, $groupResources[$group] ?? []);
            }
            foreach (array_unique($targets) as $resource) {
                $available = $resourceActions[$resource] ?? [];
                $actions = $rule['actions'] === '*' ? $available : array_intersect($rule['actions'], $available);
                foreach ($actions as $action) {
                    $keys["{$resource}.{$action}"] = true;
                }
            }
        }

        return collect(array_keys($keys));
    }

    /** resource => [full action list], from the catalog. */
    private function resourceActions(): array
    {
        $sets = config('rbac.action_sets');
        $out = [];
        foreach (config('rbac.resources') as $resource => $def) {
            $actions = is_string($def['actions']) ? $sets[$def['actions']] : $def['actions'];
            $out[$resource] = array_values(array_unique(array_merge($actions, $def['extra'] ?? [])));
        }

        return $out;
    }

    /** group => [resources]. */
    private function groupResources(): array
    {
        $out = [];
        foreach (config('rbac.resources') as $resource => $def) {
            $out[$def['group']][] = $resource;
        }

        return $out;
    }
}
