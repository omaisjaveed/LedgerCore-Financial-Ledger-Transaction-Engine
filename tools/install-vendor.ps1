$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

$lock = Get-Content "$root\composer.lock" -Raw | ConvertFrom-Json
$packages = @()
$packages += $lock.packages
$packages += $lock.'packages-dev'

$vendor = Join-Path $root 'vendor'
New-Item -ItemType Directory -Force -Path $vendor | Out-Null

$installed = @{}
$total = $packages.Count
$i = 0

foreach ($pkg in $packages) {
    $i++
    $name = $pkg.name
    $version = $pkg.version
    $target = Join-Path $vendor ($name -replace '/', [IO.Path]::DirectorySeparatorChar)

    if (Test-Path (Join-Path $target 'composer.json')) {
        Write-Host "[$i/$total] SKIP $name"
        $installed[$name] = $version
        continue
    }

    $url = $pkg.dist.url
    if (-not $url) {
        throw "No dist URL for $name"
    }

    $zip = Join-Path $env:TEMP ("composer-" + ($name -replace '[\\/]', '-') + ".zip")
    Write-Host "[$i/$total] GET $name ($version)"

    Invoke-WebRequest -Uri $url -OutFile $zip -UseBasicParsing -Headers @{ 'User-Agent' = 'LedgerCore-Installer' }

    $extractRoot = Join-Path $env:TEMP ("composer-extract-" + ($name -replace '[\\/]', '-'))
    if (Test-Path $extractRoot) { Remove-Item -Recurse -Force $extractRoot }
    New-Item -ItemType Directory -Force -Path $extractRoot | Out-Null

    Expand-Archive -Path $zip -DestinationPath $extractRoot -Force
    $inner = Get-ChildItem $extractRoot | Select-Object -First 1
    if (-not $inner) { throw "Empty archive for $name" }

    $parent = Split-Path $target -Parent
    New-Item -ItemType Directory -Force -Path $parent | Out-Null
    if (Test-Path $target) { Remove-Item -Recurse -Force $target }
    Move-Item $inner.FullName $target

    Remove-Item -Force $zip -ErrorAction SilentlyContinue
    Remove-Item -Recurse -Force $extractRoot -ErrorAction SilentlyContinue

    $installed[$name] = $version
}

# Minimal installed.json for Composer
$installedJson = @()
foreach ($pkg in $packages) {
    $copy = $pkg | ConvertTo-Json -Depth 50 | ConvertFrom-Json
    $installedJson += $copy
}

$composerDir = Join-Path $vendor 'composer'
New-Item -ItemType Directory -Force -Path $composerDir | Out-Null
$installedJson | ConvertTo-Json -Depth 50 | Set-Content -Path (Join-Path $composerDir 'installed.json') -Encoding UTF8

Write-Host "Packages extracted. Running dump-autoload..."
php C:\composer\composer.phar dump-autoload -o --no-interaction
Write-Host "DONE"
