param(
    [int]$Port = 8000
)

$ErrorActionPreference = "Continue"
$RootDir = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
$BackendDir = Join-Path $RootDir "backend-laravel"
$ScriptsDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$Helpers = Join-Path $ScriptsDir "cbt-helpers.ps1"
. $Helpers

Clear-Host
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host "        CBT SEKOLAH - UPDATE VERSI TERBARU           " -ForegroundColor Cyan
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host ""

$phpDir = Resolve-CbtPhp83Dir
if (-not $phpDir) {
    Write-Host "[ERROR] PHP 8.3+ tidak ditemukan! Jalankan SETUP_WINDOWS11.bat terlebih dahulu." -ForegroundColor Red
    exit 1
}
$env:PATH = "$phpDir;" + $env:PATH
$phpExe = Join-Path $phpDir "php.exe"

if (-not (Get-Command git -ErrorAction SilentlyContinue)) {
    Write-Host "[ERROR] Git tidak ditemukan di komputer ini." -ForegroundColor Red
    exit 1
}

# 1. Hentikan server CBT jika sedang berjalan supaya tidak bentrok file lock
if (Test-CbtTcpPort "127.0.0.1" $Port 600) {
    Write-Host "[1/5] Menghentikan sementara server CBT yang sedang berjalan..." -ForegroundColor Yellow
    & (Join-Path $ScriptsDir "stop-cbt.ps1") -Port $Port
}

# 2. Ambil pembaruan kode dari GitHub
Write-Host "[2/5] Mengunduh pembaruan kode dari GitHub..." -ForegroundColor Cyan
Set-Location $RootDir
$global:LASTEXITCODE = 0
git pull origin main
if ($LASTEXITCODE -ne 0) {
    Write-Host "[INFO] Mencoba ulang git pull dengan backend SSL OpenSSL..." -ForegroundColor Yellow
    $global:LASTEXITCODE = 0
    git -c http.sslBackend=openssl pull origin main
}
if ($LASTEXITCODE -ne 0) {
    Write-Host "[ERROR] Gagal mengunduh pembaruan dari GitHub. Pastikan internet aktif atau tidak ada konflik file lokal." -ForegroundColor Red
    exit 1
}
Write-Host "[OK] Kode berhasil diperbarui." -ForegroundColor Green

# 3. Perbarui paket PHP (Composer) bila diperlukan
Set-Location $BackendDir
Write-Host "[3/5] Memeriksa dependensi PHP (Composer)..." -ForegroundColor Cyan
$composerCmd = $null
$localComposerBat = Join-Path $phpDir "composer.bat"
if (Test-Path $localComposerBat) {
    $composerCmd = $localComposerBat
} elseif (Get-Command composer -ErrorAction SilentlyContinue) {
    $composerCmd = (Get-Command composer).Source
}

if ($composerCmd) {
    $global:LASTEXITCODE = 0
    & $composerCmd install --no-interaction --prefer-dist
    if ($LASTEXITCODE -ne 0) {
        Write-Host "[PERINGATAN] composer install keluar dengan kode $LASTEXITCODE, lanjut memeriksa migrasi." -ForegroundColor Yellow
    } else {
        Write-Host "[OK] Dependensi PHP mutakhir." -ForegroundColor Green
    }
} else {
    Write-Host "[INFO] Composer tidak ditemukan, melewati langkah composer install." -ForegroundColor Yellow
}

# 4. Migrasi database aman (TIDAK menghapus data yang ada) & bersihkan cache
Write-Host "[4/5] Menjalankan migrasi database aman & membersihkan cache..." -ForegroundColor Cyan
$global:LASTEXITCODE = 0
& $phpExe artisan migrate --force
if ($LASTEXITCODE -ne 0) {
    Write-Host "[ERROR] Migrasi database gagal! Pastikan MariaDB/MySQL menyala (atau SQLite bisa diakses)." -ForegroundColor Red
    exit 1
}
if (-not (Test-Path (Join-Path $BackendDir "public\storage"))) {
    & $phpExe artisan storage:link | Out-Null
}
& $phpExe artisan optimize:clear | Out-Null
Write-Host "[OK] Database aman & cache diperbarui." -ForegroundColor Green

# 5. Build aset frontend (Vite) bila Node/npm tersedia
Write-Host "[5/5] Membangun aset tampilan (CSS/JS)..." -ForegroundColor Cyan
$npmExe = if (Test-Path "C:\Program Files\nodejs\npm.cmd") {
    "C:\Program Files\nodejs\npm.cmd"
} elseif (Get-Command npm.cmd -ErrorAction SilentlyContinue) {
    (Get-Command npm.cmd).Source
} else {
    $null
}

if ($npmExe) {
    $global:LASTEXITCODE = 0
    & $npmExe install --prefer-offline --no-audit --no-fund
    if ($LASTEXITCODE -eq 0) {
        $global:LASTEXITCODE = 0
        & $npmExe run build
        if ($LASTEXITCODE -eq 0) {
            Write-Host "[OK] Aset frontend selesai di-build." -ForegroundColor Green
        } else {
            Write-Host "[PERINGATAN] npm run build gagal (kode $LASTEXITCODE)." -ForegroundColor Yellow
        }
    } else {
        Write-Host "[PERINGATAN] npm install gagal (kode $LASTEXITCODE)." -ForegroundColor Yellow
    }
} else {
    Write-Host "[INFO] Node.js/npm tidak ditemukan, melewati build aset." -ForegroundColor Yellow
}

Write-Host ""
Write-Host "=====================================================" -ForegroundColor Green
Write-Host "  UPDATE CBT SEKOLAH SELESAI!                        " -ForegroundColor Green
Write-Host "=====================================================" -ForegroundColor Green
Write-Host "  Silakan klik 2x START_CBT.bat untuk menyalakan server." -ForegroundColor Cyan
Write-Host ""
