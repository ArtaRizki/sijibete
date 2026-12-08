param(
    [int]$Port = 8000,
    [string]$ZipUrl = "https://github.com/ArtaRizki/sijibete/archive/refs/heads/main.zip"
)

$ErrorActionPreference = "Stop"
$RootDir = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
$BackendDir = Join-Path $RootDir "backend-laravel"
$ScriptsDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$Helpers = Join-Path $ScriptsDir "cbt-helpers.ps1"
. $Helpers

Clear-Host
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host "     CBT SEKOLAH - UPDATE VIA DOWNLOAD ZIP (NO GIT)  " -ForegroundColor Cyan
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host ""

$phpDir = Resolve-CbtPhp83Dir
if (-not $phpDir) {
    Write-Host "[ERROR] PHP 8.3+ tidak ditemukan! Jalankan SETUP_WINDOWS11.bat terlebih dahulu." -ForegroundColor Red
    exit 1
}
$env:PATH = "$phpDir;" + $env:PATH
$phpExe = Join-Path $phpDir "php.exe"

# 1. Hentikan server CBT jika sedang berjalan supaya tidak bentrok file lock
if (Test-CbtTcpPort "127.0.0.1" $Port 600) {
    Write-Host "[1/5] Menghentikan sementara server CBT yang sedang berjalan..." -ForegroundColor Yellow
    & (Join-Path $ScriptsDir "stop-cbt.ps1") -Port $Port
} else {
    Write-Host "[1/5] Server CBT sudah dalam keadaan mati (siap update)." -ForegroundColor DarkGray
}

# 2. Unduh paket ZIP terbaru dari GitHub (tanpa perlu aplikasi Git) & timpa kode secara aman
$tmpStamp = Get-Date -Format "yyyyMMddHHmmss"
$tmpZip = Join-Path $env:TEMP ("cbt-update-" + $tmpStamp + ".zip")
$tmpExtract = Join-Path $env:TEMP ("cbt-update-" + $tmpStamp)

try {
    Write-Host "[2/5] Mengunduh pembaruan aplikasi (ZIP) dari GitHub..." -ForegroundColor Cyan
    Invoke-CbtDownloadFile -Url $ZipUrl -OutFile $tmpZip
    $zipSizeMb = [Math]::Round((Get-Item $tmpZip).Length / 1MB, 2)
    Write-Host "[OK] File update terunduh ($zipSizeMb MB)." -ForegroundColor Green

    Write-Host "     Mengekstrak dan menyalin file pembaruan (data .env, database, & gambar tetap aman)..." -ForegroundColor White
    if (Test-Path $tmpExtract) { Remove-Item -Path $tmpExtract -Recurse -Force }
    Expand-Archive -Path $tmpZip -DestinationPath $tmpExtract -Force

    $extractedArtisan = Get-ChildItem -Path $tmpExtract -Recurse -Filter "artisan" -ErrorAction SilentlyContinue |
        Where-Object { $_.Directory.Name -eq "backend-laravel" } |
        Select-Object -First 1

    if (-not $extractedArtisan) {
        throw "Struktur ZIP pembaruan tidak valid (folder backend-laravel\artisan tidak ditemukan)."
    }

    $sourceRoot = Split-Path -Parent $extractedArtisan.DirectoryName

    # Gunakan robocopy bawaan Windows; kecualikan folder/file data sekolah agar 100% aman
    $global:LASTEXITCODE = 0
    & robocopy $sourceRoot $RootDir /E /NFL /NDL /NJH /NJS /NC /NS /NP `
        /XD ".git" "vendor" "node_modules" "storage" "backups" "test-recordings" `
        /XF ".env" "database.sqlite" "setup-windows11.log" | Out-Null

    if ($LASTEXITCODE -ge 8) {
        throw "Gagal menyalin file pembaruan (robocopy exit code: $LASTEXITCODE)."
    }

    Write-Host "[OK] Kode aplikasi berhasil diperbarui." -ForegroundColor Green
} finally {
    Remove-Item -Path $tmpZip -Force -ErrorAction SilentlyContinue
    Remove-Item -Path $tmpExtract -Recurse -Force -ErrorAction SilentlyContinue
}

# 3. Perbarui paket PHP (Composer) bila tersedia
Set-Location $BackendDir
$ErrorActionPreference = "Continue"
Write-Host "[3/5] Memeriksa dependensi PHP (Composer)..." -ForegroundColor Cyan

$composerPhar = Join-Path $phpDir "composer.phar"
$localComposerBat = Join-Path $phpDir "composer.bat"
$composerCmd = $null
if (Test-Path $localComposerBat) {
    $composerCmd = $localComposerBat
} elseif (Get-Command composer -ErrorAction SilentlyContinue) {
    $composerCmd = (Get-Command composer).Source
}

if (Test-Path $composerPhar) {
    $global:LASTEXITCODE = 0
    & $phpExe $composerPhar install --no-interaction --prefer-dist
    if ($LASTEXITCODE -ne 0) {
        Write-Host "[PERINGATAN] composer install keluar dengan kode $LASTEXITCODE, lanjut memeriksa migrasi." -ForegroundColor Yellow
    } else {
        Write-Host "[OK] Dependensi PHP mutakhir." -ForegroundColor Green
    }
} elseif ($composerCmd) {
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
