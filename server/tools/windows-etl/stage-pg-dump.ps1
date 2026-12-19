param(
    [Parameter(Mandatory)] [string] $Destination,
    [Parameter(Mandatory)] [string] $Cache,
    [Parameter(Mandatory)] [string] $Scratch
)

$ErrorActionPreference = 'Stop'

# Keep the Windows packages, imported DLLs, and license paths in sync when upgrading the ETL's pg_dump.
$packages = @(
    @{
        Name = 'postgresql-16.16-h6aafb1b_0'
        Sha256 = '3ef512ce02fb9059bf06cf70b6327a38427a056c6068c7d35cbd6897c9c8c273'
        Binaries = @('pg_dump.exe')
        License = 'COPYRIGHT'
    },
    @{
        Name = 'libpq-16.16-h43e12c5_0'
        Sha256 = '30a7eb9c61ffd553e7edd4f7c910aab46786f0b2b57b0972bdb838dedf54de93'
        Binaries = @('libpq.dll')
        License = 'COPYRIGHT'
    },
    @{
        Name = 'openssl-3.5.10-hcddeb53_0'
        Sha256 = '9573f874b2873e225e42fff83afa3c37dadab6d4cdf7b511385dbcaef3248d61'
        Binaries = @('libcrypto-3-x64.dll', 'libssl-3-x64.dll')
        License = 'LICENSE.txt'
    },
    @{
        Name = 'krb5-1.22.2-h719d79b_2'
        Sha256 = '63ff03324e903eb01a715ccf357df56d66224e61952fd6615d86490ebefb3285'
        Binaries = @('gssapi64.dll', 'krb5_64.dll', 'comerr64.dll', 'k5sprt64.dll', 'krbcc64.dll')
        License = 'doc/notice.rst'
    },
    @{
        Name = 'libzlib-1.3.2-h6590445_4'
        Sha256 = '49fabae8c6e54e79121eebd0e627f564c6680ae7b7c8bf8c49a604f3002a8a42'
        Binaries = @('zlib.dll')
        License = 'LICENSE'
    }
)

function Expand-CondaFiles {
    param([IO.Compression.ZipArchive] $Package, [string] $EntryName, [string[]] $Files, [string] $Directory)

    $entry = $Package.GetEntry($EntryName)
    if ($null -eq $entry) { throw "The PostgreSQL dependency archive is missing $EntryName." }
    $archive = Join-Path $Directory $EntryName
    [IO.Compression.ZipFileExtensions]::ExtractToFile($entry, $archive)
    & tar.exe -xf $archive -C $Directory @Files
    if ($LASTEXITCODE -ne 0) { throw "Could not extract $EntryName (tar exited with code $LASTEXITCODE)." }
}

$bin = Join-Path $Destination 'bin'
$licenses = Join-Path $Destination 'licenses'
foreach ($directory in @($Cache, $Scratch, $bin, $licenses)) {
    [void][IO.Directory]::CreateDirectory($directory)
}

foreach ($package in $packages) {
    $name = $package.Name
    $archive = Join-Path $Cache "$name.conda"
    if (!(Test-Path -LiteralPath $archive -PathType Leaf) -or
        (Get-FileHash -LiteralPath $archive -Algorithm SHA256).Hash -ne $package.Sha256) {
        $download = Join-Path $Scratch "$name.conda"
        Invoke-WebRequest -Uri "https://conda.anaconda.org/conda-forge/win-64/$name.conda" `
            -OutFile $download -TimeoutSec 120 -MaximumRetryCount 2
        if ((Get-FileHash -LiteralPath $download -Algorithm SHA256).Hash -ne $package.Sha256) {
            throw "The checksum for the PostgreSQL dependency $name did not match."
        }
        Move-Item -LiteralPath $download -Destination $archive -Force
    }

    $unpacked = Join-Path $Scratch $name
    [void][IO.Directory]::CreateDirectory($unpacked)
    $binaries = @($package.Binaries | ForEach-Object { "Library/bin/$_" })
    $notice = "info/licenses/$($package.License)"
    $zip = [IO.Compression.ZipFile]::OpenRead($archive)
    try {
        Expand-CondaFiles $zip "pkg-$name.tar.zst" $binaries $unpacked
        Expand-CondaFiles $zip "info-$name.tar.zst" @($notice) $unpacked
    } finally { $zip.Dispose() }

    foreach ($binary in $binaries) {
        Copy-Item -LiteralPath (Join-Path $unpacked $binary) -Destination $bin
    }
    Copy-Item -LiteralPath (Join-Path $unpacked $notice) -Destination (Join-Path $licenses "$name.txt")
}

Copy-Item -LiteralPath (Join-Path $PSScriptRoot 'pg-dump-archiver-notice.txt') -Destination $licenses
$version = & (Join-Path $bin 'pg_dump.exe') --version
if ($LASTEXITCODE -ne 0) { throw "The bundled pg_dump.exe could not start (exit $LASTEXITCODE)." }
Write-Host "Bundling $version"
