<?php

namespace App\Models\Concerns;

use App\Models\TeamLeader;

/**
 * Keeps a denormalized `team_lead_name` snapshot in sync with `team_lead_id`.
 *
 * The FK is the source of truth; the name is copied from the lookup on every
 * create/edit so transactional documents preserve the team lead as it read at
 * the time (history), even if the master name is later corrected.
 *
 * Bulk ETL inserts bypass model events and set `team_lead_name` explicitly.
 */
trait HasTeamLeadSnapshot
{
    /** @var array<int,?string> in-process id → name cache */
    protected static array $teamLeadNameCache = [];

    public static function bootHasTeamLeadSnapshot(): void
    {
        static::saving(function ($model) {
            if (! $model->isDirty('team_lead_id')) {
                return;
            }

            $id = $model->team_lead_id;

            if ($id === null) {
                $model->team_lead_name = null;

                return;
            }

            if (! array_key_exists($id, static::$teamLeadNameCache)) {
                static::$teamLeadNameCache[$id] = TeamLeader::whereKey($id)->value('name');
            }

            $model->team_lead_name = static::$teamLeadNameCache[$id];
        });
    }
}
