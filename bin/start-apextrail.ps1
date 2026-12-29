<#
.SYNOPSIS
    Starts the complete ApexTrail (FunBikes Rebuild) full-stack application locally:
    Laravel 12 REST API (http://127.0.0.1:8000) + Next.js Frontend (http://localhost:3000),
    waits for health checks, opens the browser, and cleans up both servers on Ctrl+C.
#>
param(
    [switch]$NoBrowser,
    [switch]$Dev
)

$ErrorActionPreference = "Stop"

$RepoRoot = (Resolve-Path (Join-Path $PSScriptRoot "..")).Path
$BackendDir = Join-Path $RepoRoot "backend"
$FrontendDir = Join-Path $RepoRoot "frontend"
$SqlitePath = Join-Path $BackendDir "database\database.sqlite"
$NextBuildId = Join-Path $FrontendDir ".next\BUILD_ID"

Write-Host ""
Write-Host "==========================================" -ForegroundColor Cyan
Write-Host "   ApexTrail Full-Stack Local Launcher    " -ForegroundColor Cyan
Write-Host "==========================================" -ForegroundColor Cyan
Write-Host "Workspace: $RepoRoot"

# Ensure SQLite database exists and is migrated/seeded on first boot
if (-not (Test-Path $SqlitePath)) {
    Write-Host "[1/4] Initializing local SQLite database & demo catalog..." -ForegroundColor Yellow
    New-Item -ItemType File -Path $SqlitePath -Force | Out-Null
    Push-Location $BackendDir
    try {
        & php artisan migrate --seed --force
        if ($LASTEXITCODE -ne 0) { throw "Backend migration/seeding failed." }
    } finally {
        Pop-Location
    }
} else {
    Write-Host "[1/4] Local database detected ($SqlitePath)." -ForegroundColor Green
}

# Build Next.js production bundle automatically if missing and not using -Dev
if (-not $Dev -and -not (Test-Path $NextBuildId)) {
    Write-Host "[2/4] Building Next.js production bundle..." -ForegroundColor Yellow
    Push-Location $FrontendDir
    try {
        & npm.cmd run build
        if ($LASTEXITCODE -ne 0) { throw "Frontend production build failed." }
    } finally {
        Pop-Location
    }
} else {
    Write-Host "[2/4] Next.js application ready." -ForegroundColor Green
}

$backendProc = $null
$frontendProc = $null

function Stop-ExistingPortProcess([int]$Port) {
    $conns = Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue
    foreach ($c in $conns) {
        if ($c.OwningProcess -gt 0) {
            $proc = Get-Process -Id $c.OwningProcess -ErrorAction SilentlyContinue
            if ($proc -and ($proc.ProcessName -in @("php", "node"))) {
                Write-Host "Stopping existing $($proc.ProcessName) listener on port $Port (PID $($proc.Id))..." -ForegroundColor DarkYellow
                cmd /c "taskkill /PID $($proc.Id) /T /F >nul 2>&1"
            }
        }
    }
}

try {
    Stop-ExistingPortProcess 8000
    Stop-ExistingPortProcess 3000

    Write-Host "[3/4] Starting Laravel API server on http://127.0.0.1:8000 ..." -ForegroundColor Yellow
    $BackendPublicDir = Join-Path $BackendDir "public"
    $BackendServerScript = Join-Path $BackendDir "vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
    $HasOpcache = $false
    try {
        $phpExtDir = (& php -r "echo ini_get('extension_dir');" 2>$null)
        if ($phpExtDir -and (Test-Path (Join-Path $phpExtDir "php_opcache.dll"))) {
            $HasOpcache = $true
        }
    } catch {}

    if ($HasOpcache -and (Test-Path $BackendServerScript)) {
        $backendProc = Start-Process -FilePath "php" `
            -ArgumentList "-d", "zend_extension=opcache", "-d", "opcache.enable=1", "-d", "opcache.enable_cli=1", "-d", "opcache.memory_consumption=128", "-d", "opcache.max_accelerated_files=10000", "-S", "127.0.0.1:8000", "..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php" `
            -WorkingDirectory $BackendPublicDir `
            -PassThru `
            -NoNewWindow
    } else {
        $backendProc = Start-Process -FilePath "php" `
            -ArgumentList "artisan", "serve", "--host=127.0.0.1", "--port=8000" `
            -WorkingDirectory $BackendDir `
            -PassThru `
            -NoNewWindow
    }

    $apiReady = $false
    for ($i = 0; $i -lt 30; $i++) {
        try {
            $res = Invoke-WebRequest -Uri "http://127.0.0.1:8000/api/v1/health" -UseBasicParsing -TimeoutSec 2
            if ($res.StatusCode -eq 200) { $apiReady = $true; break }
        } catch {}
        Start-Sleep -Milliseconds 300
    }
    if (-not $apiReady) {
        throw "Laravel API failed to respond on http://127.0.0.1:8000/api/v1/health"
    }
    # Pre-warm storefront bootstrap so the first page open renders immediately
    try { Invoke-WebRequest -Uri "http://127.0.0.1:8000/api/v1/storefront/home" -UseBasicParsing -TimeoutSec 3 | Out-Null } catch {}

    $feMode = if ($Dev) { "dev" } else { "start" }
    Write-Host "[4/4] Starting Next.js ($feMode) server on http://localhost:3000 ..." -ForegroundColor Yellow
    $frontendProc = Start-Process -FilePath "npm.cmd" `
        -ArgumentList "run", $feMode, "--", "-p", "3000" `
        -WorkingDirectory $FrontendDir `
        -PassThru `
        -NoNewWindow

    $webReady = $false
    for ($i = 0; $i -lt 40; $i++) {
        try {
            $res = Invoke-WebRequest -Uri "http://localhost:3000" -UseBasicParsing -TimeoutSec 2
            if ($res.StatusCode -eq 200) { $webReady = $true; break }
        } catch {}
        Start-Sleep -Milliseconds 500
    }
    if (-not $webReady) {
        throw "Next.js frontend failed to respond on http://localhost:3000"
    }

    Write-Host ""
    Write-Host "ApexTrail is LIVE locally!" -ForegroundColor Green
    Write-Host "  Storefront:   http://localhost:3000" -ForegroundColor White
    Write-Host "  Admin Portal: http://localhost:3000/admin" -ForegroundColor White
    Write-Host "  API Health:   http://127.0.0.1:8000/api/v1/health" -ForegroundColor White
    Write-Host ""
    Write-Host "  Demo Customer: dev-rider@apextrail.example / DevRiderPass!2026" -ForegroundColor Gray
    Write-Host "  Demo Admin:    dev-admin@apextrail.example / DevAdminPass!2026" -ForegroundColor Gray
    Write-Host "  Demo Coupon:   TRAIL10DEMO" -ForegroundColor Gray
    Write-Host ""
    Write-Host "Press Ctrl+C to stop both servers cleanly." -ForegroundColor Cyan

    if (-not $NoBrowser -and $env:APEXTRAIL_NO_BROWSER -ne "1") {
        Start-Process "http://localhost:3000"
    }

    while ($true) {
        if ($backendProc.HasExited -or $frontendProc.HasExited) {
            throw "One of the background servers exited unexpectedly."
        }
        Start-Sleep -Seconds 1
    }
}
finally {
    Write-Host ""
    Write-Host "Shutting down ApexTrail local servers..." -ForegroundColor Yellow
    if ($frontendProc -and -not $frontendProc.HasExited) {
        cmd /c "taskkill /PID $($frontendProc.Id) /T /F >nul 2>&1"
    }
    if ($backendProc -and -not $backendProc.HasExited) {
        cmd /c "taskkill /PID $($backendProc.Id) /T /F >nul 2>&1"
    }
    Write-Host "Stopped." -ForegroundColor Green
}
