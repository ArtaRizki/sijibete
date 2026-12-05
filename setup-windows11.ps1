# ==============================================================================
# CBT Sekolah - Automated Setup untuk Windows 11 Kosongan
# Otomatis install: VC++ Redistributable, Git, PHP 8.3, Composer, Node.js LTS,
# MariaDB Server, konfigurasi php.ini + SSL CA, clone repo (jika belum ada),
# migrasi + seeder demo, build aset Vite, lalu menjalankan server lokal.
#
# Cara pakai: Klik 2x file SETUP_WINDOWS11.bat
# ==============================================================================

param(
    [string]$RepoUrl = "https://github.com/ArtaRizki/sijibete.git",
    [string]$InstallDir = "",
    [int]$Port = 8000,
    [switch]$SkipRun
)

$ErrorActionPreference = "Stop"
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

function Write-Step([string]$Msg) {
    Write-Host ""
    Write-Host ">>> $Msg" -ForegroundColor Cyan
}

function Write-Ok([string]$Msg) {
    Write-Host "    [OK] $Msg" -ForegroundColor Green
}

function Write-Warn([string]$Msg) {
    Write-Host "    [INFO] $Msg" -ForegroundColor Yellow
}

function Refresh-SessionPath {
    $machinePath = [Environment]::GetEnvironmentVariable("Path", "Machine")
    $userPath = [Environment]::GetEnvironmentVariable("Path", "User")
    $combined = @($machinePath, $userPath) -join ";"
    $env:PATH = $combined
}

function Install-WingetPkg([string]$Id, [string]$Label, [string]$OverrideArgs = "") {
    Write-Host "    Memasang $Label ($Id)..." -ForegroundColor White
    $args = @(
        "install", "--id", $Id, "--exact", "--silent",
        "--accept-package-agreements", "--accept-source-agreements",
        "--disable-interactivity"
    )
    if ($OverrideArgs -ne "") {
        $args += @("--override", $OverrideArgs)
    }
    & winget @args
    $code = $LASTEXITCODE
    # 0 = sukses, -1978335189 (0x8A15002B) = sudah terpasang versi terbaru
    if ($code -ne 0 -and $code -ne -1978335189) {
        Write-Warn "winget mengembalikan kode $code untuk $Id (melanjutkan verifikasi manual)..."
    }
    Refresh-SessionPath
}

function Find-Php83Exe {
    $candidates = @()

    # 1. Laragon PHP 8.3+
    if (Test-Path "C:\laragon\bin\php") {
        $candidates += Get-ChildItem "C:\laragon\bin\php" -Directory -ErrorAction SilentlyContinue |
            Where-Object { $_.Name -match "php-8\.[3-9]" } |
            Sort-Object Name -Descending |
            ForEach-Object { Join-Path $_.FullName "php.exe" }
    }

    # 2. WinGet PHP 8.3/8.4 packages
    $wingetPkgRoot = Join-Path $env:LOCALAPPDATA "Microsoft\WinGet\Packages"
    if (Test-Path $wingetPkgRoot) {
        $candidates += Get-ChildItem $wingetPkgRoot -Directory -Filter "PHP.PHP.8.*" -ErrorAction SilentlyContinue |
            Sort-Object Name -Descending |
            ForEach-Object {
                Get-ChildItem $_.FullName -Recurse -Filter "php.exe" -ErrorAction SilentlyContinue |
                    Select-Object -First 1 -ExpandProperty FullName
            }
    }

    # 3. Standard Program Files / C:\php
    foreach ($root in @("C:\Program Files\PHP", "C:\php", "C:\tools\php")) {
        if (Test-Path $root) {
            $candidates += Get-ChildItem $root -Recurse -Filter "php.exe" -ErrorAction SilentlyContinue |
                Select-Object -ExpandProperty FullName
        }
    }

    # 4. Current PATH
    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($cmd) {
        try {
            $realBin = (& $cmd.Source -r "echo PHP_BINARY;" 2>$null)
            if ($realBin -and (Test-Path $realBin)) { $candidates += $realBin }
        } catch {}
        $candidates += $cmd.Source
    }

    foreach ($exe in ($candidates | Where-Object { $_ -and (Test-Path $_) } | Select-Object -Unique)) {
        try {
            $ver = (& $exe -r "echo PHP_VERSION_ID;" 2>$null)
            if ([int]$ver -ge 80300) {
                return $exe
            }
        } catch {}
    }

    return $null
}

function Find-MysqlClientExe {
    $candidates = @()

    foreach ($base in @(
        "C:\Program Files\MariaDB*",
        "C:\Program Files (x86)\MariaDB*",
        "C:\laragon\bin\mysql\mysql*",
        "C:\xampp\mysql"
    )) {
        $dirs = Get-Item $base -ErrorAction SilentlyContinue
        foreach ($d in $dirs) {
            foreach ($name in @("mariadb.exe", "mysql.exe")) {
                $p = Join-Path $d.FullName "bin\$name"
                if (Test-Path $p) { $candidates += $p }
            }
        }
    }

    foreach ($name in @("mariadb", "mysql")) {
        $cmd = Get-Command $name -ErrorAction SilentlyContinue
        if ($cmd) { $candidates += $cmd.Source }
    }

    return ($candidates | Select-Object -Unique | Select-Object -First 1)
}

function Download-FileSafe([string]$Url, [string]$OutFile) {
    $dir = Split-Path -Parent $OutFile
    if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Force -Path $dir | Out-Null }

    if (Get-Command curl.exe -ErrorAction SilentlyContinue) {
        & curl.exe -4 -fsSL --retry 3 -o $OutFile $Url
        if ($LASTEXITCODE -eq 0 -and (Test-Path $OutFile) -and (Get-Item $OutFile).Length -gt 1000) {
            return
        }
    }
    Invoke-WebRequest -Uri $Url -OutFile $OutFile -UseBasicParsing
}

function Configure-PhpIni([string]$PhpExe) {
    $phpDir = Split-Path -Parent $PhpExe
    $iniPath = Join-Path $phpDir "php.ini"

    if (-not (Test-Path $iniPath)) {
        $devIni = Join-Path $phpDir "php.ini-development"
        $prodIni = Join-Path $phpDir "php.ini-production"
        if (Test-Path $devIni) {
            Copy-Item $devIni $iniPath -Force
        } elseif (Test-Path $prodIni) {
            Copy-Item $prodIni $iniPath -Force
        } else {
            New-Item -ItemType File -Path $iniPath -Force | Out-Null
        }
        Write-Ok "Membuat php.ini baru di $iniPath"
    }

    # Pastikan cacert.pem tersedia agar Composer & HTTPS tidak error SSL
    $cacertPath = Join-Path $phpDir "extras\ssl\cacert.pem"
    if (-not (Test-Path $cacertPath)) {
        Write-Host "    Mengunduh sertifikat SSL (cacert.pem)..." -ForegroundColor White
        Download-FileSafe "https://curl.se/ca/cacert.pem" $cacertPath
    }

    $content = Get-Content -Raw -Path $iniPath

    # Aktifkan extension_dir = "ext"
    if ($content -match '(?m)^;\s*extension_dir\s*=\s*"ext"') {
        $content = $content -replace '(?m)^;\s*extension_dir\s*=\s*"ext"', 'extension_dir = "ext"'
    } elseif ($content -notmatch '(?m)^extension_dir\s*=') {
        $content += "`nextension_dir = `"ext`"`n"
    }

    # Aktifkan seluruh ekstensi PHP yang dibutuhkan Laravel 13 + Excel + GD
    $requiredExts = @(
        "curl", "exif", "fileinfo", "gd", "intl", "mbstring",
        "mysqli", "openssl", "pdo_mysql", "pdo_sqlite", "sqlite3", "zip"
    )
    foreach ($ext in $requiredExts) {
        $pattern = "(?m)^;\s*extension\s*=\s*(php_)?$ext(\.dll)?\s*$"
        if ($content -match $pattern) {
            $content = $content -replace $pattern, "extension=$ext"
        } elseif ($content -notmatch "(?m)^extension\s*=\s*(php_)?$ext(\.dll)?\s*$") {
            $content += "`nextension=$ext"
        }
    }

    # Pengaturan CA bundle & resource limits
    $escapedCa = $cacertPath.Replace('\', '\\')
    $settings = @{
        "curl.cainfo"         = "`"$escapedCa`""
        "openssl.cafile"      = "`"$escapedCa`""
        "memory_limit"        = "512M"
        "upload_max_filesize" = "16M"
        "post_max_size"       = "20M"
        "max_execution_time"  = "120"
    }
    foreach ($k in $settings.Keys) {
        $val = $settings[$k]
        $keyRegex = [regex]::Escape($k)
        if ($content -match "(?m)^;?\s*$keyRegex\s*=.*$") {
            $content = [regex]::Replace($content, "(?m)^;?\s*$keyRegex\s*=.*$", "$k = $val")
        } else {
            $content += "`n$k = $val"
        }
    }

    [System.IO.File]::WriteAllText($iniPath, $content, [System.Text.UTF8Encoding]::new($false))
    Write-Ok "Konfigurasi php.ini (12 ekstensi + SSL CA) selesai."
}

Clear-Host
Write-Host "=================================================================" -ForegroundColor Cyan
Write-Host "     CBT SEKOLAH - AUTO SETUP WINDOWS 11 (ZERO TO RUNNING)       " -ForegroundColor Cyan
Write-Host "=================================================================" -ForegroundColor Cyan

# Cek winget
if (-not (Get-Command winget -ErrorAction SilentlyContinue)) {
    Write-Host "[ERROR] 'winget' (App Installer) tidak ditemukan di Windows ini." -ForegroundColor Red
    Write-Host "Silakan update 'App Installer' dari Microsoft Store terlebih dahulu, lalu jalankan ulang script ini." -ForegroundColor Yellow
    exit 1
}

# 1. Install Visual C++ Redistributable (wajib untuk PHP 8.3 di Windows 11 baru)
Write-Step "[1/8] Memeriksa Visual C++ Redistributable & Git..."
Install-WingetPkg "Microsoft.VCRedist.2015+.x64" "Visual C++ Redistributable (x64)"

if (-not (Get-Command git -ErrorAction SilentlyContinue)) {
    Install-WingetPkg "Git.Git" "Git"
} else {
    Write-Ok "Git sudah terpasang ($(git --version))."
}

# 2. Install PHP 8.3+
Write-Step "[2/8] Memeriksa PHP 8.3+..."
$phpExe = Find-Php83Exe
if (-not $phpExe) {
    Install-WingetPkg "PHP.PHP.8.3" "PHP 8.3"
    $phpExe = Find-Php83Exe
}
if (-not $phpExe) {
    throw "PHP 8.3 gagal dideteksi setelah instalasi. Coba tutup & buka ulang SETUP_WINDOWS11.bat."
}
$phpDir = Split-Path -Parent $phpExe
$env:PATH = "$phpDir;" + $env:PATH
Write-Ok "PHP terdeteksi: $phpExe ($(& $phpExe -r 'echo PHP_VERSION;'))"
Configure-PhpIni $phpExe

# 3. Install Composer (standalone composer.phar agar 100% stabil tanpa GUI)
Write-Step "[3/8] Memeriksa Composer..."
$composerPhar = Join-Path $phpDir "composer.phar"
$composerBat = Join-Path $phpDir "composer.bat"
if (-not (Get-Command composer -ErrorAction SilentlyContinue)) {
    if (-not (Test-Path $composerPhar)) {
        Write-Host "    Mengunduh composer.phar resmi..." -ForegroundColor White
        Download-FileSafe "https://getcomposer.org/download/latest-stable/composer.phar" $composerPhar
    }
    $batContent = "@echo off`r`n`"%~dp0php.exe`" `"%~dp0composer.phar`" %*`r`n"
    [System.IO.File]::WriteAllText($composerBat, $batContent, [System.Text.Encoding]::ASCII)
    Write-Ok "Composer siap di $composerBat"
} else {
    Write-Ok "Composer sudah terpasang."
}

# 4. Install Node.js LTS
Write-Step "[4/8] Memeriksa Node.js LTS & npm..."
if (-not (Get-Command node -ErrorAction SilentlyContinue)) {
    Install-WingetPkg "OpenJS.NodeJS.LTS" "Node.js LTS"
}
if (-not (Get-Command node -ErrorAction SilentlyContinue)) {
    # Fallback default Node path
    if (Test-Path "C:\Program Files\nodejs\node.exe") {
        $env:PATH = "C:\Program Files\nodejs;" + $env:PATH
    }
}
if (-not (Get-Command node -ErrorAction SilentlyContinue)) {
    throw "Node.js tidak ditemukan di PATH. Coba jalankan ulang SETUP_WINDOWS11.bat."
}
Write-Ok "Node.js terdeteksi ($(node -v)) & npm ($(npm -v))."

# 5. Install / Nyalakan MariaDB Server
Write-Step "[5/8] Memeriksa MariaDB / MySQL Server (Port 3306)..."
$defaultDbPass = "cbtpassword123"
$port3306Open = Test-NetConnection -ComputerName 127.0.0.1 -Port 3306 -InformationLevel Quiet -WarningAction SilentlyContinue

if (-not $port3306Open) {
    $dbSvc = Get-Service -ErrorAction SilentlyContinue | Where-Object { $_.Name -match "^(MariaDB|MySQL)" } | Select-Object -First 1
    if ($dbSvc) {
        Write-Host "    Menyalakan service $($dbSvc.Name)..." -ForegroundColor White
        Start-Service -Name $dbSvc.Name -ErrorAction SilentlyContinue
        Start-Sleep -Seconds 3
        $port3306Open = Test-NetConnection -ComputerName 127.0.0.1 -Port 3306 -InformationLevel Quiet -WarningAction SilentlyContinue
    }
}

if (-not $port3306Open) {
    Install-WingetPkg "MariaDB.Server" "MariaDB Server" "SERVICENAME=MariaDB PASSWORD=$defaultDbPass PORT=3306 UTF8=1 /qn /norestart"
    Start-Sleep -Seconds 3
    $dbSvc = Get-Service -ErrorAction SilentlyContinue | Where-Object { $_.Name -match "^(MariaDB|MySQL)" } | Select-Object -First 1
    if ($dbSvc -and $dbSvc.Status -ne "Running") {
        Start-Service -Name $dbSvc.Name -ErrorAction SilentlyContinue
        Start-Sleep -Seconds 3
    }
    $port3306Open = Test-NetConnection -ComputerName 127.0.0.1 -Port 3306 -InformationLevel Quiet -WarningAction SilentlyContinue
}

if (-not $port3306Open) {
    throw "Port 3306 (MariaDB/MySQL) belum aktif. Pastikan service MariaDB/XAMPP/Laragon menyala."
}

$mysqlExe = Find-MysqlClientExe
if (-not $mysqlExe) {
    throw "Client mysql.exe / mariadb.exe tidak ditemukan."
}
Write-Ok "Database aktif di port 3306 (client: $mysqlExe)."

# Deteksi password root yang bekerja ("" kosong atau $defaultDbPass)
$workingDbPass = $null
foreach ($candidatePass in @("", $defaultDbPass)) {
    try {
        if ($candidatePass -eq "") {
            & $mysqlExe -h 127.0.0.1 -P 3306 -u root -e "SELECT 1;" *> $null
        } else {
            & $mysqlExe -h 127.0.0.1 -P 3306 -u root "-p$candidatePass" -e "SELECT 1;" *> $null
        }
        if ($LASTEXITCODE -eq 0) {
            $workingDbPass = $candidatePass
            break
        }
    } catch {}
}

if ($null -eq $workingDbPass) {
    Write-Warn "Password root MySQL/MariaDB berbeda dari default."
    $workingDbPass = Read-Host "Masukkan password user 'root' MariaDB/MySQL di laptop ini"
}

# Buat database cbt_sekolah
$createDbSql = "CREATE DATABASE IF NOT EXISTS cbt_sekolah CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if ($workingDbPass -eq "") {
    & $mysqlExe -h 127.0.0.1 -P 3306 -u root -e $createDbSql
} else {
    & $mysqlExe -h 127.0.0.1 -P 3306 -u root "-p$workingDbPass" -e $createDbSql
}
if ($LASTEXITCODE -ne 0) { throw "Gagal membuat database cbt_sekolah." }
Write-Ok "Database 'cbt_sekolah' siap."

# 6. Siapkan folder proyek (pakai folder lokal jika sudah ada, atau git clone dari GitHub)
Write-Step "[6/8] Menyiapkan Source Code CBT Sekolah..."
$scriptRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
if (Test-Path (Join-Path $scriptRoot "backend-laravel\artisan")) {
    $projectDir = $scriptRoot
    Write-Ok "Menggunakan folder proyek lokal: $projectDir"
} else {
    $projectDir = if ($InstallDir -ne "") { $InstallDir } else { Join-Path $scriptRoot "cbt-sekolah" }
    if (-not (Test-Path (Join-Path $projectDir "backend-laravel\artisan"))) {
        Write-Host "    Cloning repository $RepoUrl ke $projectDir ..." -ForegroundColor White
        & git -c http.schannelCheckRevoke=false clone -4 $RepoUrl $projectDir
        if ($LASTEXITCODE -ne 0) {
            & git clone $RepoUrl $projectDir
            if ($LASTEXITCODE -ne 0) { throw "Gagal clone repository $RepoUrl." }
        }
    }
    Write-Ok "Repository siap di $projectDir"
}

$backendDir = Join-Path $projectDir "backend-laravel"
Set-Location $backendDir

# 7. Konfigurasi .env, Composer, Migrasi, Seeder & Vite Build
Write-Step "[7/8] Install Dependensi Laravel, Migrasi Database & Build Frontend..."

$envPath = Join-Path $backendDir ".env"
if (-not (Test-Path $envPath)) {
    Copy-Item (Join-Path $backendDir ".env.example") $envPath -Force
}

$envText = Get-Content -Raw -Path $envPath
$envUpdates = [ordered]@{
    "APP_NAME"         = '"CBT Sekolah"'
    "APP_ENV"          = "local"
    "APP_DEBUG"        = "true"
    "APP_URL"          = "http://127.0.0.1:$Port"
    "APP_TIMEZONE"     = "Asia/Jakarta"
    "APP_LOCALE"       = "id"
    "APP_FAKER_LOCALE" = "id_ID"
    "DB_CONNECTION"    = "mysql"
    "DB_HOST"          = "127.0.0.1"
    "DB_PORT"          = "3306"
    "DB_DATABASE"      = "cbt_sekolah"
    "DB_USERNAME"      = "root"
    "DB_PASSWORD"      = $workingDbPass
    "SESSION_DRIVER"   = "file"
    "CACHE_STORE"      = "file"
    "QUEUE_CONNECTION" = "sync"
}
foreach ($k in $envUpdates.Keys) {
    $v = $envUpdates[$k]
    $kr = [regex]::Escape($k)
    if ($envText -match "(?m)^#?\s*$kr=.*$") {
        $envText = [regex]::Replace($envText, "(?m)^#?\s*$kr=.*$", "$k=$v")
    } else {
        $envText += "`n$k=$v"
    }
}
[System.IO.File]::WriteAllText($envPath, $envText, [System.Text.UTF8Encoding]::new($false))
Write-Ok "File backend-laravel/.env berhasil dikonfigurasi."

Write-Host "    Menjalankan composer install..." -ForegroundColor White
if (Test-Path $composerPhar) {
    & $phpExe $composerPhar install --no-interaction --prefer-dist
} else {
    & composer install --no-interaction --prefer-dist
}
if ($LASTEXITCODE -ne 0) { throw "composer install gagal." }

if ($envText -notmatch '(?m)^APP_KEY=base64:') {
    & $phpExe artisan key:generate --force
}

& $phpExe artisan storage:link --force 2>$null | Out-Null

Write-Host "    Menjalankan migrasi database & data demo..." -ForegroundColor White
& $phpExe artisan migrate:fresh --seed --force
if ($LASTEXITCODE -ne 0) { throw "php artisan migrate:fresh --seed gagal." }

& $phpExe artisan db:seed --class=CbtDemoExamSeeder --force
if ($LASTEXITCODE -ne 0) { throw "CbtDemoExamSeeder gagal." }

# Pastikan jadwal ujian demo CBT26X berlaku hari ini
$syncDateSql = "USE cbt_sekolah; UPDATE exam_schedules SET exam_date = CURDATE(), start_time = '00:00:00', end_time = '23:59:00' WHERE token = 'CBT26X'; UPDATE exam_periods SET start_date = LEAST(start_date, CURDATE()), end_date = GREATEST(end_date, DATE_ADD(CURDATE(), INTERVAL 7 DAY)) WHERE id = 1;"
if ($workingDbPass -eq "") {
    & $mysqlExe -h 127.0.0.1 -P 3306 -u root -e $syncDateSql
} else {
    & $mysqlExe -h 127.0.0.1 -P 3306 -u root "-p$workingDbPass" -e $syncDateSql
}
Write-Ok "Database termigrasi & akun demo siap (Token ujian hari ini: CBT26X)."

Write-Host "    Menjalankan npm install & npm run build..." -ForegroundColor White
& npm install --no-audit --no-fund
if ($LASTEXITCODE -ne 0) { throw "npm install gagal." }
& npm run build
if ($LASTEXITCODE -ne 0) { throw "npm run build gagal." }
Write-Ok "Aset Tailwind + KaTeX + WYSIWYG berhasil di-build."

# 8. Buka Firewall Private (agar HP Android di Wi-Fi sama bisa mengakses) & Jalankan Server
Write-Step "[8/8] Menyiapkan Firewall LAN & Menjalankan CBT Sekolah..."
try {
    $ruleName = "CBT Sekolah Local Server (Port $Port)"
    if (-not (Get-NetFirewallRule -DisplayName $ruleName -ErrorAction SilentlyContinue)) {
        New-NetFirewallRule -DisplayName $ruleName -Direction Inbound -Protocol TCP -LocalPort $Port -Profile Private -Action Allow | Out-Null
        Write-Ok "Aturan Windows Firewall (Private LAN port $Port) ditambahkan."
    }
} catch {
    Write-Warn "Lewati konfigurasi Firewall otomatis (tidak wajib untuk akses 127.0.0.1)."
}

Write-Host ""
Write-Host "=================================================================" -ForegroundColor Green
Write-Host "  SETUP SELESAI 100%! CBT SEKOLAH SIAP DIGUNAKAN!                " -ForegroundColor Green
Write-Host "=================================================================" -ForegroundColor Green
Write-Host "  Login Panel  : http://127.0.0.1:$Port/login" -ForegroundColor Yellow
Write-Host "  Portal Murid : http://127.0.0.1:$Port/ujian/masuk" -ForegroundColor Yellow
Write-Host "  Super Admin  : admin@cbt.local / password" -ForegroundColor White
Write-Host "  Admin Sekolah: adminsekolah@cbt.local / password" -ForegroundColor White
Write-Host "  Guru / Walkel: guru@cbt.local / password" -ForegroundColor White
Write-Host "  Murid Demo   : NISN 12121213 | Token CBT26X" -ForegroundColor White
Write-Host ""
Write-Host "  Untuk menjalankan lagi lain waktu, cukup klik 2x START_CBT.bat" -ForegroundColor Cyan
Write-Host "=================================================================" -ForegroundColor Green

if (-not $SkipRun) {
    Set-Location $projectDir
    & (Join-Path $projectDir "start-dev.ps1")
    Start-Sleep -Seconds 3
    Start-Process "http://127.0.0.1:$Port/login"
}
