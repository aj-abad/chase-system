<?php

/*
|--------------------------------------------------------------------------
| RBAC catalog (Phase 2)
|--------------------------------------------------------------------------
| Single source of truth for the permission surface. `rbac:sync` reads this
| to (1) seed `roles`, (2) materialize the `permissions` catalog, and
| (3) backfill users.role_id from users.level.
|
| Permission key = "{resource}.{action}". Actions mirror the legacy USER
| bitmap columns (ALLOW->view, INSERT->create, CHANGE->edit, DELETE->delete,
| PRINT->print, POST->post, UNPOST->unpost, CANCEL->cancel) plus per-resource
| specialized verbs. Groups mirror the legacy matrix-editor tabs.
|
| Decisions (SME 2026-07-08): role-based v1, full-surface enforcement, hard
| cutover. See docs/ghidra-analysis/coverage/P2_PLAN.md.
*/

// Report categories (registry.json "category") => permission-key slug. Each becomes
// a `reports-{slug}` resource in the Reports group with a single `view` action, so
// each category of reports is gated independently. The reports *endpoint* is left
// intentionally uncataloged (open to any authenticated user); per-category filtering
// happens in ReportController. Keep in sync with storage/app/reports/registry.json.
$reportCategories = [
    'Accounting' => 'accounting',
    'Costing' => 'costing',
    'Point of Sale' => 'pos',
    'Sales' => 'sales',
    'Transactions' => 'transactions',
    'Inventory' => 'inventory',
    'Master' => 'master',
];

$reportResources = [];
foreach ($reportCategories as $slug) {
    $reportResources["reports-{$slug}"] = ['group' => 'Reports', 'actions' => ['view']];
}

return [

    // Levels that bypass every permission check.
    'superadmin_levels' => ['SYSTEM', 'ADMINISTRATOR'],

    // Role catalog: code => [name, is_superadmin, display_order].
    // The 12 migrated users.level values + ADMINISTRATOR/AR_OFFICER (legacy
    // dropdown roles with no live users, seeded for completeness).
    'roles' => [
        'SYSTEM' => ['System', true, 1],
        'ADMINISTRATOR' => ['Administrator', true, 2],
        'MANAGERIAL' => ['Managerial', false, 3],
        'SUPERVISORY' => ['Supervisory', false, 4],
        'CLERK' => ['Clerk', false, 5],
        'REPORTS' => ['Reports', false, 6],
        'AR_OFFICER' => ['A/R Officer', false, 7],
        'DISPATCH_OFFICER' => ['Dispatch Officer', false, 8],
        'BILLER' => ['Biller', false, 9],
        'CASHIER' => ['Cashier', false, 10],
        'CONSOLIDATOR' => ['Consolidator', false, 11],
        'WH_SUPERVISOR' => ['Warehouse Supervisor', false, 12],
        'WH_CHECKER' => ['Warehouse Checker', false, 13],
        'PICKER' => ['Picker', false, 14],
    ],

    // Named action bundles referenced by resources below.
    'action_sets' => [
        'lookup' => ['view', 'create', 'edit', 'delete'],
        'master' => ['view', 'create', 'edit', 'delete', 'print'],
        'document' => ['view', 'create', 'edit', 'delete', 'print', 'post', 'unpost', 'cancel'],
    ],

    // resource => [group, actions (set-name or explicit list), extra (specialized verbs)]
    'resources' => [

        // ---- Maintenance (master files + lookups) ----
        'items' => ['group' => 'Maintenance', 'actions' => 'master'],
        'customers' => ['group' => 'Maintenance', 'actions' => 'master'],
        'suppliers' => ['group' => 'Maintenance', 'actions' => 'master'],
        'customer-types' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'customer-groups' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'customer-discounts' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'customer-value-cards' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'areas' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'routes' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'departments' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'classifications' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'categories' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'sub-categories' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'units-of-measure' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'bad-order-types' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'item-types' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'branches' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'vehicles' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'salesman-groups' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'salesmen' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'salesman-phones' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'team-leaders' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'ar-codes' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'companies' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'banks' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'depository-accounts' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'discounts' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'add-ons' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'rounding-rules' => ['group' => 'Maintenance', 'actions' => 'lookup'],
        'stock-locations' => ['group' => 'Maintenance', 'actions' => 'lookup'],

        // ---- Transaction (documents) ----
        'order-slips' => ['group' => 'Transaction', 'actions' => 'document'],
        'sales-invoices' => ['group' => 'Transaction', 'actions' => 'document'],
        'credit-memos' => ['group' => 'Transaction', 'actions' => 'document', 'extra' => ['scan']],
        'damage-memos' => ['group' => 'Transaction', 'actions' => 'document', 'extra' => ['claim', 'scan']],
        // close/reopen are the PO's own terminal pair (legacy "Close P.O.");
        // `suggested` is the reorder proposal, gated as a read of the module.
        'purchase-orders' => ['group' => 'Transaction', 'actions' => 'document', 'extra' => ['close', 'reopen', 'suggested']],
        'stock-receivings' => ['group' => 'Transaction', 'actions' => 'document', 'extra' => ['scan']],
        'transfer-ins' => ['group' => 'Transaction', 'actions' => 'document'],
        'transfer-outs' => ['group' => 'Transaction', 'actions' => 'document'],
        'location-transfers' => ['group' => 'Transaction', 'actions' => 'document'],
        'misc-stock-ins' => ['group' => 'Transaction', 'actions' => 'document'],
        'misc-stock-outs' => ['group' => 'Transaction', 'actions' => 'document'],
        'physical-inventories' => ['group' => 'Transaction', 'actions' => 'document'],
        'stock-adjustments' => ['group' => 'Transaction', 'actions' => 'document'],
        'picklists' => ['group' => 'Transaction', 'actions' => 'document', 'extra' => ['scan']],
        'pickup-authorities' => ['group' => 'Transaction', 'actions' => 'document', 'extra' => ['claim']],
        // edit + delete landed with the Invoice Item List: a WRR is editable
        // while OPEN and deletable while nothing downstream references it.
        'warehouse-manifests' => ['group' => 'Transaction', 'actions' => ['view', 'create', 'edit', 'delete', 'print', 'post', 'unpost', 'cancel']],
        'van-loadings' => ['group' => 'Transaction', 'actions' => 'document', 'extra' => ['release', 'scan']],
        // Full `document` set: unpost + delete landed with the servicing tail,
        // so the resource now carries the same verbs as every other document.
        // Roles that take the Transaction group with actions '*' pick both up;
        // the explicit-list warehouse roles (PICKER / WH_CHECKER /
        // CONSOLIDATOR) deliberately do not.
        'servicing-orders' => ['group' => 'Transaction', 'actions' => 'document', 'extra' => ['claim', 'release', 'complete', 'scan']],
        'dispatch-clearings' => ['group' => 'Transaction', 'actions' => ['view', 'create', 'edit', 'delete', 'print', 'post', 'unpost', 'cancel'], 'extra' => ['fill', 'surrender']],

        // ---- Accounting ----
        'ar-ledgers' => ['group' => 'Accounting', 'actions' => 'document', 'extra' => ['pay']],
        // `verify` is the legacy Verify Payment gate: a collection cannot post
        // until it is verified, so withholding this bit from the collector who
        // captured it is how a branch enforces segregation of duties.
        'ar-payments' => ['group' => 'Accounting', 'actions' => 'document', 'extra' => ['verify', 'unverify']],
        'remittances' => ['group' => 'Accounting', 'actions' => ['view', 'create', 'edit', 'delete', 'print', 'post', 'unpost', 'cancel']],
        'cashier-deposits' => ['group' => 'Accounting', 'actions' => ['view', 'create', 'edit', 'delete', 'print', 'post', 'unpost']],
        'cashier-switchings' => ['group' => 'Accounting', 'actions' => ['view', 'create', 'edit', 'delete', 'print', 'post', 'unpost', 'cancel']],
        'cheques' => ['group' => 'Accounting', 'actions' => ['view', 'create', 'edit', 'delete', 'print', 'post', 'unpost', 'cancel'], 'extra' => ['deposit', 'clear', 'bounce', 'replace']],
        'vouchers' => ['group' => 'Accounting', 'actions' => 'document'],
        'credit-notes' => ['group' => 'Accounting', 'actions' => ['view', 'create', 'edit', 'delete', 'print', 'post', 'unpost', 'cancel'], 'extra' => ['reprint']],

        // ---- System ----
        'users' => ['group' => 'System', 'actions' => ['view', 'create', 'edit', 'delete']],
        'roles' => ['group' => 'System', 'actions' => ['view', 'edit']],
        'modules' => ['group' => 'System', 'actions' => ['view', 'create', 'edit', 'delete']],
        'database-backups' => ['group' => 'System', 'actions' => ['view', 'create', 'delete'], 'extra' => ['download']],
        'sms-messages' => ['group' => 'System', 'actions' => ['view'], 'extra' => ['ingest', 'reprocess']],
        'sms-bad-orders' => ['group' => 'System', 'actions' => ['view'], 'extra' => ['resolve']],
        'vendors' => ['group' => 'System', 'actions' => ['view', 'edit'], 'extra' => ['link']],
        'audit-trails' => ['group' => 'System', 'actions' => ['view']],

        // ---- Reports (one resource per category; the /reports endpoint itself is
        // uncataloged and open — visibility is filtered per category in ReportController) ----
        ...$reportResources,
    ],

    /*
     | Starter role profiles — seeded into permission_role by `rbac:seed-profiles`
     | (only into roles that have NO permissions yet, unless --force). After the
     | initial seed the DB is authoritative and all edits happen via the admin UI.
     |
     | Data-informed by `rbac:derive-profiles` (the migrated matrix) + docs/RBAC.md
     | role semantics. PICKER / WH_CHECKER / CONSOLIDATOR are hand-authored (their
     | migrated matrices are empty or too varied to derive). SYSTEM / ADMINISTRATOR
     | are superadmin (bypass) and are not seeded.
     |
     | Each rule grants `actions` on resources selected by `groups` and/or
     | `resources`; actions => '*' means every action the resource declares.
     | Actions a resource does not declare are ignored.
     */
    'profiles' => [
        'CLERK' => [
            ['groups' => ['Maintenance', 'Transaction', 'Accounting', 'Reports'], 'actions' => '*'],
        ],
        'SUPERVISORY' => [
            ['groups' => ['Transaction', 'Accounting'], 'actions' => '*'],
            ['groups' => ['Maintenance', 'Reports'], 'actions' => ['view', 'print']],
            // RBAC administration — SUPERVISORY manages users/roles alongside SYSTEM/ADMINISTRATOR.
            ['resources' => ['users', 'roles', 'modules', 'audit-trails'], 'actions' => '*'],
            // SMS operator inbox — the only System-group resources SUPERVISORY runs day to day.
            ['resources' => ['sms-messages', 'sms-bad-orders'], 'actions' => '*'],
        ],
        'MANAGERIAL' => [
            ['groups' => ['Transaction', 'Accounting'], 'actions' => '*'],
            ['groups' => ['Maintenance', 'Reports'], 'actions' => ['view', 'print']],
            ['resources' => ['audit-trails'], 'actions' => ['view']],
        ],
        'WH_SUPERVISOR' => [
            ['groups' => ['Transaction'], 'actions' => '*'],
            ['groups' => ['Accounting', 'Maintenance', 'Reports'], 'actions' => ['view', 'print']],
        ],
        'REPORTS' => [
            ['groups' => ['Transaction', 'Accounting'], 'actions' => ['view', 'print']],
            ['groups' => ['Maintenance', 'Reports'], 'actions' => ['view']],
        ],
        'AR_OFFICER' => [
            ['resources' => ['ar-ledgers', 'ar-payments', 'remittances', 'cheques', 'cashier-deposits', 'credit-notes', 'vouchers'], 'actions' => '*'],
            ['resources' => ['customers', 'audit-trails'], 'actions' => ['view']],
            ['groups' => ['Reports'], 'actions' => ['view']],
        ],
        'DISPATCH_OFFICER' => [
            ['resources' => ['dispatch-clearings', 'warehouse-manifests', 'van-loadings', 'transfer-ins', 'transfer-outs', 'location-transfers', 'physical-inventories', 'stock-adjustments'], 'actions' => '*'],
            ['resources' => ['sales-invoices', 'credit-memos', 'order-slips'], 'actions' => ['view', 'create', 'edit', 'print', 'post']],
            ['resources' => ['items', 'customers'], 'actions' => ['view']],
            ['groups' => ['Reports'], 'actions' => ['view']],
        ],
        'CASHIER' => [
            ['resources' => ['order-slips', 'sales-invoices', 'credit-memos'], 'actions' => ['view', 'create', 'edit', 'print', 'post']],
            ['resources' => ['ar-payments', 'remittances', 'cashier-deposits', 'cheques'], 'actions' => ['view', 'create', 'edit', 'print', 'post']],
            ['resources' => ['customers', 'items'], 'actions' => ['view']],
            ['groups' => ['Reports'], 'actions' => ['view']],
        ],
        'BILLER' => [
            ['resources' => ['order-slips', 'sales-invoices', 'credit-memos'], 'actions' => ['view', 'create', 'edit', 'print', 'post']],
            ['resources' => ['customers', 'items'], 'actions' => ['view']],
            ['groups' => ['Reports'], 'actions' => ['view']],
        ],
        'CONSOLIDATOR' => [
            ['resources' => ['picklists', 'servicing-orders', 'warehouse-manifests', 'order-slips'], 'actions' => ['view', 'create', 'edit', 'print']],
            ['resources' => ['sales-invoices', 'items'], 'actions' => ['view']],
            ['groups' => ['Reports'], 'actions' => ['view']],
        ],
        'WH_CHECKER' => [
            ['resources' => ['stock-receivings'], 'actions' => ['scan']],
            ['resources' => ['purchase-orders'], 'actions' => ['view']],
            ['resources' => ['picklists', 'servicing-orders', 'van-loadings', 'credit-memos', 'damage-memos'], 'actions' => ['view', 'scan']],
            // Releasing is the end of the scan: the station that counted the
            // goods creates and prints the WRR, as the legacy scan program did.
            ['resources' => ['warehouse-manifests'], 'actions' => ['view', 'scan', 'create', 'print']],
            ['resources' => ['stock-receivings', 'physical-inventories'], 'actions' => ['view', 'create', 'edit']],
            ['resources' => ['order-slips', 'items'], 'actions' => ['view']],
            ['resources' => ['reports-inventory', 'reports-transactions'], 'actions' => ['view']],
        ],
        'PICKER' => [
            ['resources' => ['stock-receivings'], 'actions' => ['view', 'scan']],
            ['resources' => ['picklists', 'servicing-orders'], 'actions' => ['view', 'edit', 'scan']],
            ['resources' => ['van-loadings', 'credit-memos', 'damage-memos'], 'actions' => ['view', 'scan']],
            ['resources' => ['warehouse-manifests'], 'actions' => ['view', 'create', 'print']],
            ['resources' => ['order-slips', 'items'], 'actions' => ['view']],
            ['resources' => ['reports-inventory'], 'actions' => ['view']],
        ],
    ],

    /*
     | Enforcement policy for the AuthorizeRoute middleware.
     |
     | Writes + lifecycle/specialized verbs are always gated by their resolved
     | `{resource}.{action}` key. Reads (GET) are gated too, EXCEPT on resources
     | in `read_open_groups` — the Maintenance masters + lookups the UI needs as
     | form pickers everywhere (their WRITES stay gated). `ungated` lists exact
     | `/api/...` paths that bypass entirely: auth/session utilities + reference
     | pickers whose name collides with a managed resource.
     */
    'read_open_groups' => ['Maintenance'],

    // registry.json "category" => reports-{slug} permission suffix. Read by
    // ReportController to filter the index and gate show()/export() per category.
    'report_categories' => $reportCategories,

    'ungated' => [
        'user',
        'user/change-password',
        'logout',
        'time',
        'vendors',   // GET vendor picker; vendor management is vendor-links / auto-link / {vendor}/supplier
    ],
];
