param([string] $OutputDirectory)

$ErrorActionPreference = 'Stop'

$repo = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '../../..')).Path
$dist = Join-Path $repo 'dist'
if (!$OutputDirectory) { $OutputDirectory = $dist }

$stage = Join-Path $dist ('.build-etl-' + [guid]::NewGuid().ToString('N').Substring(0, 12))
$postgresql = Join-Path $stage 'postgresql'
$publish = Join-Path $stage 'publish'
[void][IO.Directory]::CreateDirectory($stage)

try {
    & (Join-Path $PSScriptRoot 'stage-pg-dump.ps1') `
        -Destination $postgresql -Cache (Join-Path $dist '.build-cache/conda') -Scratch (Join-Path $stage 'packages')

    & dotnet publish (Join-Path $PSScriptRoot 'ChaseETL.csproj') --configuration Release --output $publish
    if ($LASTEXITCODE -ne 0) { throw "ChaseETL publish failed (exit $LASTEXITCODE)." }

    $executable = Join-Path $publish 'ChaseETL.exe'
    # Append a ZIP with offsets relative to the executable so Chase can read it without starting the importer.
    $stream = [IO.File]::Open($executable, [IO.FileMode]::Open, [IO.FileAccess]::ReadWrite)
    try {
        $stream.Position = $stream.Length
        $zip = [IO.Compression.ZipArchive]::new($stream, [IO.Compression.ZipArchiveMode]::Create, $true)
        try {
            Get-ChildItem -LiteralPath $postgresql -File -Recurse | ForEach-Object {
                $entry = [IO.Path]::GetRelativePath($stage, $_.FullName).Replace('\', '/')
                [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $_.FullName, $entry)
            }
        } finally { $zip.Dispose() }
    } finally { $stream.Dispose() }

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
