<#
.SYNOPSIS
    Runs the complete ApexTrail pre-launch verification pipeline:
    1. Laravel Pint style check
    2. Full PHPUnit backend suite
    3. Frontend unit tests, ESLint, TypeScript check, and Next.js production build
#>
$ErrorActionPreference = "Stop"

$RepoRoot = (Resolve-Path (Join-Path $PSScriptRoot "..")).Path
$BackendDir = Join-Path $RepoRoot "backend"
$FrontendDir = Join-Path $RepoRoot "frontend"

Write-Host ""
Write-Host "=== [1/4] Verifying Laravel code formatting (Pint) ===" -ForegroundColor Cyan
Push-Location $BackendDir
try {
    & php vendor/bin/pint --test
    if ($LASTEXITCODE -ne 0) { throw "Pint check failed." }

    Write-Host ""
    Write-Host "=== [2/4] Running Laravel PHPUnit test suite ===" -ForegroundColor Cyan
    & php artisan test
    if ($LASTEXITCODE -ne 0) { throw "PHPUnit suite failed." }
} finally {
    Pop-Location
}

Write-Host ""
Write-Host "=== [3/4] Running Frontend Unit Tests, ESLint & TypeScript ===" -ForegroundColor Cyan
Push-Location $FrontendDir
try {
    & npm.cmd run test:unit
    if ($LASTEXITCODE -ne 0) { throw "Frontend unit tests failed." }
    & npm.cmd run lint
    if ($LASTEXITCODE -ne 0) { throw "Frontend ESLint failed." }
    & npx.cmd tsc --noEmit
    if ($LASTEXITCODE -ne 0) { throw "Frontend TypeScript check failed." }

    Write-Host ""
    Write-Host "=== [4/4] Building Frontend Production Bundle ===" -ForegroundColor Cyan
    & npm.cmd run build
    if ($LASTEXITCODE -ne 0) { throw "Next.js production build failed." }
} finally {
    Pop-Location
}

Write-Host ""
Write-Host "ALL PRE-LAUNCH CHECKS PASSED CLEANLY." -ForegroundColor Green
