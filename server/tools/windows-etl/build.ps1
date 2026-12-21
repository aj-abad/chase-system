param([string] $OutputDirectory)

$ErrorActionPreference = 'Stop'

$repo = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '../../..')).Path
$dist = Join-Path $repo 'dist'
if (!$OutputDirectory) { $OutputDirectory = $dist }

$stage = Join-Path $dist ('.build-etl-' + [guid]::NewGuid().ToString('N').Substring(0, 12))
$publish = Join-Path $stage 'publish'
[void][IO.Directory]::CreateDirectory($stage)

try {
    & dotnet publish (Join-Path $PSScriptRoot 'ChaseETL.csproj') --configuration Release --output $publish
    if ($LASTEXITCODE -ne 0) { throw "ChaseETL publish failed (exit $LASTEXITCODE)." }

    $executable = Join-Path $publish 'ChaseETL.exe'
    [void][IO.Directory]::CreateDirectory($OutputDirectory)
    $output = Join-Path $OutputDirectory 'ChaseETL.exe'
    Move-Item -LiteralPath $executable -Destination $output -Force
    Write-Host "Built $output"
} finally {
    $resolvedStage = (Resolve-Path -LiteralPath $stage).Path
    $resolvedDist = (Resolve-Path -LiteralPath $dist).Path
    if ((Split-Path -Parent $resolvedStage) -eq $resolvedDist -and (Split-Path -Leaf $resolvedStage) -like '.build-etl-*') {
        Remove-Item -LiteralPath $resolvedStage -Recurse -Force
    }
}
