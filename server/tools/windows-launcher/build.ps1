param(
    [string] $Repository = $env:GITHUB_REPOSITORY,
    [string] $ReleaseTag = $(if ($env:GITHUB_REF_TYPE -eq 'tag') { $env:GITHUB_REF_NAME })
)

$ErrorActionPreference = 'Stop'

$repo = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '../../..')).Path
$output = Join-Path $repo 'dist'
$framework = Join-Path $env:WINDIR 'Microsoft.NET/Framework64/v4.0.30319'
$compiler = Join-Path $framework 'csc.exe'

function Invoke-BuildCommand {
    param([string] $Command, [string[]] $Arguments)
    & $Command @Arguments
    if ($LASTEXITCODE -ne 0) {
        throw "$Command exited with code $LASTEXITCODE."
    }
}

function Copy-TrackedFiles {
    param([string] $Project, [string] $Destination, [string[]] $Paths)
    $files = & git -c core.quotePath=false -C $repo ls-files -- @Paths
    if ($LASTEXITCODE -ne 0) {
        throw "Could not list $Project files in the checkout."
    }
    foreach ($file in $files) {
        $source = Join-Path $repo $file
        if (-not (Test-Path -LiteralPath $source -PathType Leaf)) {
            continue
        }
        $target = Join-Path $Destination $file.Substring($Project.Length + 1)
        [void][IO.Directory]::CreateDirectory((Split-Path -Parent $target))
        Copy-Item -LiteralPath $source -Destination $target
    }
}

if (-not (Test-Path -LiteralPath $compiler -PathType Leaf)) {
    throw 'The Windows .NET Framework compiler is required to build Chase.exe.'
}

& (Join-Path $PSScriptRoot '../windows-etl/update-schema.ps1')

[void][IO.Directory]::CreateDirectory($output)
$stage = Join-Path $output ('.build-' + [guid]::NewGuid().ToString('N').Substring(0, 12))
$payload = Join-Path $stage 'payload'
$server = Join-Path $payload 'server'
$client = Join-Path $stage 'client'
$archive = Join-Path $stage 'payload.zip'
$releaseIdentity = Join-Path $stage 'release.txt'
[void][IO.Directory]::CreateDirectory($stage)

try {
    Copy-TrackedFiles 'client' $client @(
        'client/app', 'client/public', 'client/nuxt.config.ts', 'client/package.json',
        'client/pnpm-lock.yaml', 'client/tailwind.config.ts', 'client/tsconfig.json'
    )
    Copy-TrackedFiles 'server' $server @(
        'server/app', 'server/bootstrap', 'server/config', 'server/database/factories',
        'server/database/seeders', 'server/lang',
        'server/public', 'server/resources', 'server/routes', 'server/storage/fonts',
        'server/storage/app/reports', 'server/.env.example', 'server/artisan',
        'server/composer.json', 'server/composer.lock'
    )
    $upgradeCommand = 'app/Console/Commands/UpgradeSchema.php'
    Copy-Item -LiteralPath (Join-Path $repo "server/$upgradeCommand") -Destination (Join-Path $server $upgradeCommand)
    $migrations = Join-Path $server 'database/migrations'
    [void][IO.Directory]::CreateDirectory($migrations)
    Get-ChildItem -LiteralPath (Join-Path $repo 'server/database/migrations') -Filter '*.php' -File |
        Copy-Item -Destination $migrations
    Copy-Item -LiteralPath (Join-Path $PSScriptRoot 'launcher-config.php') -Destination $server
    [IO.File]::WriteAllText((Join-Path $server 'bootstrap/.chase-package'), '')
    if ($ReleaseTag -and ($ReleaseTag -cnotmatch '^v\d+\.\d+\.\d+(?:-[A-Za-z0-9.-]+)?$' -or
        $Repository -cnotmatch '^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$')) {
        throw 'A release build needs a GitHub owner/repository and a vMAJOR.MINOR.PATCH tag.'
    }
    [IO.File]::WriteAllLines($releaseIdentity, [string[]] @($Repository, $ReleaseTag))

    $packagedEnvironment = Join-Path $server '.env.example'
    $settings = [IO.File]::ReadAllText($packagedEnvironment)
    $settings = $settings -creplace '(?m)^APP_NAME=[^\r\n]*', 'APP_NAME="Chase RMS"'
    $settings = $settings -creplace '(?m)^APP_ENV=[^\r\n]*', 'APP_ENV=production'
    $settings = $settings -creplace '(?m)^APP_DEBUG=[^\r\n]*', 'APP_DEBUG=false'
    $settings = $settings -creplace '(?m)^DB_CONNECTION=[^\r\n]*', 'DB_CONNECTION=pgsql'
    $settings = $settings -creplace '(?m)^DB_PORT=[^\r\n]*', 'DB_PORT=5432'
    $settings = $settings -creplace '(?m)^DB_DATABASE=[^\r\n]*', 'DB_DATABASE=rms'
    $settings = $settings -creplace '(?m)^DB_USERNAME=[^\r\n]*', 'DB_USERNAME=chase'
    $settings = $settings -creplace '(?m)^(APP_URL|SESSION_DOMAIN|REVERB_HOST|REVERB_PORT|REVERB_SERVER_PORT|REVERB_SCHEME)=[^\r\n]*\r?\n', ''
    [IO.File]::WriteAllText($packagedEnvironment, $settings)
    foreach ($directory in @('storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs')) {
        [void][IO.Directory]::CreateDirectory((Join-Path $server $directory))
    }

    $composerPath = Join-Path $server 'composer.json'
    $composerConfig = Get-Content -LiteralPath $composerPath -Raw | ConvertFrom-Json -AsHashtable
    $composerConfig.config['platform-check'] = $true
    [IO.File]::WriteAllText($composerPath, ($composerConfig | ConvertTo-Json -Depth 20))
    Invoke-BuildCommand 'composer' @(
        "--working-dir=$server", 'install', '--no-dev', '--no-interaction', '--no-scripts',
        '--prefer-dist', '--optimize-autoloader'
    )

    # Keep the staged dependency tree usable on Windows without junction permissions.
    $env:npm_config_store_dir = Join-Path $client '.pnpm-store'
    $env:npm_config_node_linker = 'hoisted'
    $env:npm_config_package_import_method = 'copy'
    Invoke-BuildCommand 'pnpm' @('--dir', $client, 'install', '--frozen-lockfile')
    $env:NUXT_PUBLIC_BACKEND_HOST_FROM_BROWSER = 'true'
    $env:NUXT_PUBLIC_BACKEND_URL = 'http://localhost:8000'
    $env:NUXT_PUBLIC_REVERB_PORT = '8090'
    Invoke-BuildCommand 'pnpm' @('--dir', $client, 'run', 'generate')
    $static = Join-Path $client '.output/public'
    if (-not (Test-Path -LiteralPath (Join-Path $static 'index.html') -PathType Leaf)) {
        throw 'Nuxt did not generate the SPA entry point.'
    }
    Move-Item -LiteralPath $static -Destination (Join-Path $payload 'client')
    Copy-Item -LiteralPath (Join-Path $PSScriptRoot 'spa-router.php') -Destination $payload

    [IO.Compression.ZipFile]::CreateFromDirectory($payload, $archive)
    $executable = Join-Path $stage 'Chase.exe'
    $icon = Join-Path $PSScriptRoot 'Chase.ico'
    $sources = @(Get-ChildItem -LiteralPath $PSScriptRoot -Filter '*.cs' -File | ForEach-Object FullName)
    Invoke-BuildCommand $compiler (@(
        '/nologo', '/target:exe', '/optimize+', '/platform:anycpu',
        "/reference:$framework/System.IO.Compression.dll",
        "/reference:$framework/System.IO.Compression.FileSystem.dll",
        "/reference:$framework/System.Web.Extensions.dll",
        "/reference:$framework/System.Drawing.dll", "/reference:$framework/System.Windows.Forms.dll",
        "/resource:$archive,Chase.Payload.zip", "/resource:$releaseIdentity,Chase.Release", "/win32icon:$icon", "/out:$executable"
    ) + $sources)

    $etlOutput = Join-Path $stage 'etl'
    Invoke-BuildCommand 'dotnet' @(
        'publish', (Join-Path $PSScriptRoot '../windows-etl/ChaseETL.csproj'),
        '--configuration', 'Release', '--output', $etlOutput
    )
    $etlExe = Join-Path $etlOutput 'ChaseETL.exe'
    Move-Item -LiteralPath $etlExe -Destination (Join-Path $output 'ChaseETL.exe') -Force
    Move-Item -LiteralPath $executable -Destination (Join-Path $output 'Chase.exe') -Force
    Write-Host "Built $(Join-Path $output 'Chase.exe')"
    Write-Host "Built $(Join-Path $output 'ChaseETL.exe')"
} finally {
    $resolvedStage = (Resolve-Path -LiteralPath $stage).Path
    $resolvedOutput = (Resolve-Path -LiteralPath $output).Path
    if ((Split-Path -Parent $resolvedStage) -eq $resolvedOutput -and (Split-Path -Leaf $resolvedStage) -like '.build-*') {
        Remove-Item -LiteralPath $resolvedStage -Recurse -Force
    }
}
