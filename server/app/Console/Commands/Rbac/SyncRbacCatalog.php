<?php

namespace App\Console\Commands\Rbac;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SyncRbacCatalog extends Command
{
    protected $signature = 'rbac:sync {--prune : delete permissions no longer declared in config/rbac.php}';

    protected $description = 'Seed roles + materialize the permissions catalog from config/rbac.php, and backfill users.role_id from level. Idempotent.';

    public function handle(): int
    {
        // 1) Roles
        foreach (config('rbac.roles') as $code => [$name, $super, $order]) {
            Role::updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'is_superadmin' => $super, 'display_order' => $order],
            );
        }
        $this->info(count(config('rbac.roles')).' roles upserted.');

        // 2) Permissions catalog
        $sets = config('rbac.action_sets');
        $seen = [];
        foreach (config('rbac.resources') as $resource => $def) {
            $actions = is_string($def['actions']) ? $sets[$def['actions']] : $def['actions'];
            $actions = array_unique(array_merge($actions, $def['extra'] ?? []));
            foreach ($actions as $action) {
                $key = "{$resource}.{$action}";
                $seen[$key] = true;
                Permission::updateOrCreate(
                    ['key' => $key],
                    [
                        'resource' => $resource,
                        'action' => $action,
                        'group' => $def['group'],
                        'label' => Str::headline($action).' — '.Str::headline($resource),
                    ],
                );
            }
        }
        $this->info(count($seen).' permissions synced across '.count(config('rbac.resources')).' resources.');

        if ($this->option('prune')) {
            $pruned = Permission::whereNotIn('key', array_keys($seen))->delete();
            $this->warn("Pruned {$pruned} stale permission(s).");
        }

        // 3) Backfill users.role_id from the legacy level string
        $roles = Role::pluck('id', 'code');
        $updated = 0;
        $unmatched = [];
        foreach (DB::table('users')->select('id', 'level')->get() as $u) {
            $rid = $roles[$u->level] ?? null;
            if ($rid) {
                DB::table('users')->where('id', $u->id)->update(['role_id' => $rid]);
                $updated++;
            } elseif ($u->level) {
                $unmatched[$u->level] = ($unmatched[$u->level] ?? 0) + 1;
            }
        }
        $this->info("Backfilled role_id on {$updated} users.");
        if ($unmatched) {
            $this->warn('Unmatched level values (no role in catalog): '.json_encode($unmatched));
        }

        return self::SUCCESS;
    }
}
