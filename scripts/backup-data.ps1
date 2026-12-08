$ErrorActionPreference = "Stop"
$RootDir = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
$BackendDir = Join-Path $RootDir "backend-laravel"
$Helpers = Join-Path (Split-Path -Parent $MyInvocation.MyCommand.Path) "cbt-helpers.ps1"
. $Helpers

Clear-Host
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host "       CBT SEKOLAH - BACKUP DATABASE & GAMBAR        " -ForegroundColor Cyan
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host ""

$envFile = Join-Path $BackendDir ".env"
if (-not (Test-Path $envFile)) {
    Write-Host "[ERROR] File .env tidak ditemukan di $BackendDir" -ForegroundColor Red
    exit 1
}

$envMap = Read-CbtEnvMap $envFile
$dbConn = if ($envMap.ContainsKey("DB_CONNECTION")) { $envMap["DB_CONNECTION"].ToLowerInvariant() } else { "sqlite" }
$timestamp = Get-Date -Format "yyyyMMdd-HHmmss"
$backupRoot = Join-Path $RootDir "backups"
$targetDir = Join-Path $backupRoot ("backup-" + $timestamp)
New-Item -ItemType Directory -Path $targetDir -Force | Out-Null

# 1. Backup Database
if ($dbConn -eq "sqlite") {
    $dbPath = if ($envMap.ContainsKey("DB_DATABASE") -and $envMap["DB_DATABASE"]) { $envMap["DB_DATABASE"] } else { "database/database.sqlite" }
    if (-not [System.IO.Path]::IsPathRooted($dbPath)) {
        $dbPath = Join-Path $BackendDir $dbPath
    }
    if (-not (Test-Path $dbPath)) {
        Write-Host "[ERROR] File SQLite tidak ditemukan: $dbPath" -ForegroundColor Red
        exit 1
    }
    Copy-Item -Path $dbPath -Destination (Join-Path $targetDir "database.sqlite") -Force
    Write-Host "[OK] Database SQLite berhasil di-backup -> database.sqlite" -ForegroundColor Green
} else {
    $dumpExe = Find-CbtMysqlDumpExe
    if (-not $dumpExe) {
        Write-Host "[ERROR] mysqldump / mariadb-dump tidak ditemukan." -ForegroundColor Red
        Write-Host "Pastikan MySQL/MariaDB (XAMPP/Laragon/MariaDB Server) terpasang." -ForegroundColor Yellow
        exit 1
    }

    $dbHost = if ($envMap.ContainsKey("DB_HOST") -and $envMap["DB_HOST"]) { $envMap["DB_HOST"] } else { "127.0.0.1" }
    $dbPort = if ($envMap.ContainsKey("DB_PORT") -and $envMap["DB_PORT"]) { $envMap["DB_PORT"] } else { "3306" }
    $dbName = if ($envMap.ContainsKey("DB_DATABASE") -and $envMap["DB_DATABASE"]) { $envMap["DB_DATABASE"] } else { "cbt_sekolah" }
    $dbUser = if ($envMap.ContainsKey("DB_USERNAME") -and $envMap["DB_USERNAME"]) { $envMap["DB_USERNAME"] } else { "root" }
    $dbPass = if ($envMap.ContainsKey("DB_PASSWORD")) { $envMap["DB_PASSWORD"] } else { "" }

    if (-not (Test-CbtTcpPort $dbHost ([int]$dbPort) 1000)) {
        Write-Host "[ERROR] MariaDB/MySQL ($dbHost`:$dbPort) belum menyala! Nyalakan terlebih dahulu (mis. klik START_CBT.bat)." -ForegroundColor Red
        exit 1
    }

    $sqlOut = Join-Path $targetDir "database.sql"
    $dumpArgs = @(
        "--host=$dbHost",
        "--port=$dbPort",
        "--user=$dbUser",
        "--single-transaction",
        "--routines",
        "--triggers",
        "--result-file=$sqlOut",
        $dbName
    )
    if ($dbPass -ne "") {
        $dumpArgs = @("--password=$dbPass") + $dumpArgs
    }

    $global:LASTEXITCODE = 0
    & $dumpExe @dumpArgs
    if ($LASTEXITCODE -ne 0 -or -not (Test-Path $sqlOut) -or (Get-Item $sqlOut).Length -eq 0) {
        Write-Host "[ERROR] Gagal membuat backup SQL database '$dbName'." -ForegroundColor Red
        exit 1
    }

    $sizeKb = [Math]::Round((Get-Item $sqlOut).Length / 1KB, 1)
    Write-Host "[OK] Database '$dbName' berhasil di-backup -> database.sql ($sizeKb KB)" -ForegroundColor Green
}

# 2. Backup Gambar Soal & Lampiran (storage/app/public)
$publicStorage = Join-Path $BackendDir "storage\app\public"
if (Test-Path $publicStorage) {
    $storageDest = Join-Path $targetDir "storage_public"
    Copy-Item -Path $publicStorage -Destination $storageDest -Recurse -Force
    $fileCount = (Get-ChildItem -Path $storageDest -Recurse -File -ErrorAction SilentlyContinue).Count
    Write-Host "[OK] Gambar soal & file unggahan tersimpan -> storage_public ($fileCount file)" -ForegroundColor Green
}

# 3. Backup file .env (konfigurasi aplikasi)
Copy-Item -Path $envFile -Destination (Join-Path $targetDir "env.backup") -Force
Write-Host "[OK] Konfigurasi (.env) tersimpan -> env.backup" -ForegroundColor Green

Write-Host ""
Write-Host "=====================================================" -ForegroundColor Green
Write-Host "  BACKUP SELESAI!                                    " -ForegroundColor Green
Write-Host "=====================================================" -ForegroundColor Green
Write-Host "  Lokasi folder backup:" -ForegroundColor White
Write-Host "  $targetDir" -ForegroundColor Yellow
Write-Host ""
Write-Host "  Tips: Salin folder ini ke Flashdisk atau Google Drive" -ForegroundColor DarkGray
Write-Host "        sebelum update aplikasi atau pindah laptop." -ForegroundColor DarkGray
Write-Host ""
