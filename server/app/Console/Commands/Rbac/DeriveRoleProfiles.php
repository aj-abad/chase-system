<?php

namespace App\Console\Commands\Rbac;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/*
 * Decodes the migrated per-user permission bitmaps (users.permissions, the
 * legacy TBLUSER ALLOW/INSERT/.../CANCEL columns) using the position->module
 * mapping documented in docs/RBAC.md, then aggregates a starter permission
 * profile per role level. Read-only analysis — writes nothing. The output is
 * the basis for seeding role_permissions (P2.1 review step); roles whose
 * matrix is all-zero (PICKER/WH_CHECKER) surface as "(all-zero)" and must be
 * hand-authored from the role semantics in docs/RBAC.md:181-192.
 */
class DeriveRoleProfiles extends Command
{
    protected $signature = 'rbac:derive-profiles {--threshold=0.5 : min fraction of users in a level that must grant a module for it to enter the profile} {--active : only active users}';

    protected $description = 'Aggregate starter role profiles from the migrated per-user permission matrix (per docs/RBAC.md).';

    /** Actions backed by the 90-char columns vs the 50-char columns. */
    private const ACTIONS_90 = ['allow', 'insert', 'change', 'delete', 'print'];

    private const ACTIONS_50 = ['post', 'unpost', 'cancel'];

    public function handle(): int
    {
        $threshold = (float) $this->option('threshold');
        $maps = $this->positionMaps();

        $q = DB::table('users')->select('level', 'permissions', 'is_active');
        if ($this->option('active')) {
            $q->where('is_active', true);
        }
        $byLevel = $q->get()->groupBy('level');

        $this->line('Starter role profiles — threshold '.round($threshold * 100).'% of a level\'s users'.($this->option('active') ? ' (active only)' : '').':');

        foreach ($byLevel->sortKeys() as $level => $users) {
            $n = $users->count();
            $tally = [];       // tally[action][module] = user count granting
            $populated = 0;

            foreach ($users as $u) {
                $perm = json_decode($u->permissions ?? 'null', true);
                if (! is_array($perm) || $perm === []) {
                    continue;
                }
                $populated++;
                foreach ($maps as $action => $posMap) {
                    $bits = (string) ($perm[$action] ?? '');
                    foreach ($posMap as $pos => $module) {
                        if (($bits[$pos] ?? '0') === '1') {
                            $tally[$action][$module] = ($tally[$action][$module] ?? 0) + 1;
                        }
                    }
                }
            }

            $this->line('');
            $this->info(sprintf('%-17s %d users (%d populated)', $level, $n, $populated));

            if (! $tally) {
                $this->line('  (all-zero matrix — no data; hand-author from role semantics)');

                continue;
            }

            foreach (array_merge(self::ACTIONS_90, self::ACTIONS_50) as $action) {
                if (empty($tally[$action])) {
                    continue;
                }
                arsort($tally[$action]);
                $mods = [];
                foreach ($tally[$action] as $module => $c) {
                    $frac = $n ? $c / $n : 0;
                    if ($frac >= $threshold) {
                        $mods[] = sprintf('%s(%d%%)', $module, round($frac * 100));
                    }
                }
                if ($mods) {
                    $this->line(sprintf('  %-6s: %s', strtoupper($action), implode(', ', $mods)));
                }
            }
        }

        return self::SUCCESS;
    }

    /**
     * position -> module-name maps per action, from docs/RBAC.md.
     * 90-char cols: Master 0-18, Transaction 40-58 (gap 53-54), Ledger 80-89.
     * 50-char cols: Transaction 0-18 (gap 13-14), Ledger 40-49.
     *
     * @return array<string, array<int, string>>
     */
    private function positionMaps(): array
    {
        $modules = [];
        foreach (DB::table('modules')->get() as $m) {
            $modules[$m->group_number][$m->code_number] = $m->name;
        }
        $name = fn (int $grp, int $code): string => $modules[$grp][$code] ?? "grp{$grp}#{$code}";

        // Transaction group codes have a 14-15 gap (positions shift by 2 after code 13).
        $transCodes = [0 => 1, 1 => 2, 2 => 3, 3 => 4, 4 => 5, 5 => 6, 6 => 7, 7 => 8, 8 => 9, 9 => 10, 10 => 11, 11 => 12, 12 => 13, 15 => 16, 16 => 17, 17 => 18, 18 => 19];

        // 90-char column layout
        $col90 = [];
        for ($p = 0; $p <= 18; $p++) {
            $col90[$p] = $name(1, $p + 1);               // Master 0-18
        }
        foreach ($transCodes as $offset => $code) {
            $col90[40 + $offset] = $name(2, $code);      // Transaction 40-58
        }
        for ($p = 80; $p <= 89; $p++) {
            $col90[$p] = $name(3, $p - 79);              // Ledger 80-89
        }

        // 50-char column layout (post/unpost/cancel)
        $col50 = [];
        foreach ($transCodes as $pos => $code) {
            $col50[$pos] = $name(2, $code);              // Transaction 0-18
        }
        for ($p = 40; $p <= 49; $p++) {
            $col50[$p] = $name(3, $p - 39);              // Ledger 40-49
        }

        $maps = [];
        foreach (self::ACTIONS_90 as $a) {
            $maps[$a] = $col90;
        }
        foreach (self::ACTIONS_50 as $a) {
            $maps[$a] = $col50;
        }

        return $maps;
    }
}
