param([string] $DumpPath)

$ErrorActionPreference = 'Stop'
$server = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '../..')).Path
$schema = Join-Path $PSScriptRoot 'Schema.sql'
$migrationFiles = @(Get-ChildItem -LiteralPath (Join-Path $server 'database/migrations') -Filter '*.php' -File | Sort-Object Name)
$catalogFiles = @('config/rbac.php', 'app/Console/Commands/Rbac/SyncRbacCatalog.php', 'app/Console/Commands/Rbac/SeedRolePermissions.php')
$sources = $migrationFiles.FullName + @($catalogFiles | ForEach-Object { Join-Path $server $_ })
$material = @($sources | ForEach-Object {
    (Split-Path -Leaf $_) + "`n" + ([IO.File]::ReadAllText($_) -replace '\r\n?', "`n")
})
$digest = [Convert]::ToHexString([Security.Cryptography.SHA256]::HashData([Text.Encoding]::UTF8.GetBytes(($material -join "`n"))))
$header = "-- Chase migration sources SHA-256 $digest"

if (!$DumpPath) {
    if ((Get-Content -LiteralPath $schema -TotalCount 1) -cne $header) {
        throw 'Refresh the ChaseETL schema snapshot from the current Laravel migrations and RBAC catalog before building.'
    }
    return
}

$dump = [IO.File]::ReadAllText((Resolve-Path -LiteralPath $DumpPath).Path) -replace '\r\n?', "`n"
$dump = $dump -creplace '(?m)^\\(?:un)?restrict [^\n]*\n', ''
$dump = $dump -creplace '(?m)^CREATE SCHEMA public;\n', ''
if ($dump -cmatch '(?m)^(?:\\|COPY |CREATE SCHEMA )' -or
    $dump -cnotmatch '(?m)^INSERT INTO public\.migrations ' -or
    $dump -cnotmatch '(?m)^INSERT INTO public\.permission_role ') {
    throw 'Use a public-schema pg_dump with column inserts from the fresh, RBAC-seeded development database.'
}

$seedTables = @('branches', 'discount_tags', 'doc_statuses', 'migrations', 'movement_types', 'number_counters',
    'pay_statuses', 'permission_role', 'permissions', 'roles', 'suppliers')
$insertedTables = [regex]::Matches($dump, '(?m)^INSERT INTO public\.([a-z_]+) ') | ForEach-Object { $_.Groups[1].Value } | Sort-Object -Unique
$unexpected = @($insertedTables | Where-Object { $_ -notin $seedTables })
if ($unexpected.Count -gt 0) {
    throw "The schema dump includes unexpected table data. Inspect the fresh database first: $($unexpected -join ', ')."
}
[IO.File]::WriteAllText($schema, "$header`n" + $dump.TrimEnd("`n") + "`n")
