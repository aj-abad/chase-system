<?php

namespace App\Services\Reports\Builders;

/**
 * Placeholder builder for reports whose legacy source was never migrated (e.g. the
 * expense reports AREPT001/002 — AEXP1/AEXP2 are absent from the new schema). Returns
 * no rows plus an explanatory note from `params.note`.
 */
class StaticEmptyBuilder implements ReportBuilder
{
    public function build(array $definition, array $filters): array
    {
        return [
            'rows' => [],
            'meta' => ['note' => $definition['params']['note'] ?? 'No data source available for this report.'],
        ];
    }
}
