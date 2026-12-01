<#
.SYNOPSIS
    Запуск full-stack проєкту «КосмоСвіт Store» (PHP 8 REST API + SQLite + Vue 3 Vite).
#>

$ErrorActionPreference = 'Stop'

$projectRoot = Split-Path -Parent $PSScriptRoot
$backendPublic = Join-Path $projectRoot 'backend\public'
$backendRouter = Join-Path $backendPublic 'index.php'
$seedScript = Join-Path $projectRoot 'backend\database\seed.php'
$frontendDir = Join-Path $projectRoot 'frontend'

# Підтягуємо оновлений PATH (корисно одразу після встановлення PHP через winget)
$env:Path = [System.Environment]::GetEnvironmentVariable('Path', 'Machine') + ';' + [System.Environment]::GetEnvironmentVariable('Path', 'User')

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    Write-Error 'PHP не знайдено у PATH. Встановіть PHP 8.2+ (наприклад: winget install PHP.PHP.8.4) та повторіть запуск.'
}

if (-not (Get-Command npm -ErrorAction SilentlyContinue)) {
    Write-Error 'Node.js / npm не знайдено у PATH. Встановіть Node.js 22+ та повторіть запуск.'
}

Write-Host '1) Перевірка та заповнення SQLite БД...' -ForegroundColor Cyan
php $seedScript

if (-not (Test-Path (Join-Path $frontendDir 'node_modules'))) {
    Write-Host '2) Встановлення залежностей фронтенду (npm install)...' -ForegroundColor Cyan
    Push-Location $frontendDir
    try {
        npm install
    } finally {
        Pop-Location
    }
}

Write-Host '3) Запуск PHP API на http://127.0.0.1:8000 ...' -ForegroundColor Green
$phpProc = Start-Process -FilePath 'php' `
    -ArgumentList @('-S', '127.0.0.1:8000', '-t', $backendPublic, $backendRouter) `
    -WorkingDirectory $projectRoot `
    -PassThru

try {
    Write-Host '4) Запуск Vue 3 фронтенду на http://localhost:5173 ...' -ForegroundColor Green
    Write-Host '   Натисніть Ctrl+C для зупинки обох серверів.' -ForegroundColor Yellow
    Push-Location $frontendDir
    try {
        npm run dev
    } finally {
        Pop-Location
    }
} finally {
    if ($phpProc -and -not $phpProc.HasExited) {
        Write-Host 'Зупинка PHP API сервера...' -ForegroundColor DarkYellow
        Stop-Process -Id $phpProc.Id -Force -ErrorAction SilentlyContinue
    }
}
