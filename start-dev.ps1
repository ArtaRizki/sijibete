# ==============================================================================
# CBT Sekolah - Windows Localhost Launcher (Hardened)
# Mendukung Laragon, XAMPP, WinGet standalone, C:\CBT-Tools\php83, & SQLite
# Cara jalankan: Klik 2x START_CBT.bat atau jalankan .\start-dev.ps1
# ==============================================================================

param(
    [int]$Port = 8000,
    [switch]$DevAssets,
    [switch]$NoBrowser
)

$ErrorActionPreference = "SilentlyContinue"
$RootDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$BackendDir = Join-Path $RootDir "backend-laravel"

function Test-TcpPort([string]$HostName, [int]$TargetPort, [int]$TimeoutMs = 800) {
    try {
        $client = New-Object System.Net.Sockets.TcpClient
        $iar = $client.BeginConnect($HostName, $TargetPort, $null, $null)
        $connected = $iar.AsyncWaitHandle.WaitOne($TimeoutMs, $false)
        if ($connected) {
            try { $client.EndConnect($iar); $client.Close(); return $true } catch {}
        }
        $client.Close()
    } catch {}
    return $false
}

Clear-Host
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host "       CBT SEKOLAH - WINDOWS LOCAL LAUNCHER          " -ForegroundColor Cyan
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host ""

# 1. Validasi folder backend
if (-not (Test-Path (Join-Path $BackendDir "artisan"))) {
    Write-Host "[ERROR] Folder 'backend-laravel' atau file 'artisan' tidak ditemukan!" -ForegroundColor Red
    Write-Host "Pastikan proyek Laravel sudah diinisialisasi di: $BackendDir" -ForegroundColor Yellow
    Pause
    exit 1
}

# 2. Cek mode DB di .env (mysql vs sqlite)
$envFile = Join-Path $BackendDir ".env"
$isSqlite = $false
if (Test-Path $envFile) {
    $envRaw = Get-Content -Raw -Path $envFile
    if ($envRaw -match '(?m)^DB_CONNECTION\s*=\s*sqlite\b') {
        $isSqlite = $true
    }
}

if ($isSqlite) {
    Write-Host "[OK] Menggunakan database SQLite lokal (tidak perlu service MySQL)." -ForegroundColor Green
} else {
    $mysqlCheck = Test-TcpPort "127.0.0.1" 3306 1000
    if (-not $mysqlCheck) {
        $dbSvc = Get-Service | Where-Object { $_.Name -match "^(MariaDB|MySQL)" } | Select-Object -First 1
        if ($dbSvc) {
            Write-Host "[INFO] Menyalakan service database ($($dbSvc.Name))..." -ForegroundColor Yellow
            Start-Service -Name $dbSvc.Name -ErrorAction SilentlyContinue
            Start-Sleep -Seconds 3
            $mysqlCheck = Test-TcpPort "127.0.0.1" 3306 1000
            if (-not $mysqlCheck) {
                # Jika gagal karena non-Admin, minta izin UAC sekali saja khusus menyalakan service DB
                Write-Host "[INFO] Meminta izin Administrator untuk menyalakan service $($dbSvc.Name)..." -ForegroundColor Yellow
                Start-Process -FilePath "net.exe" -ArgumentList @("start", $dbSvc.Name) -Verb RunAs -Wait
                Start-Sleep -Seconds 2
                $mysqlCheck = Test-TcpPort "127.0.0.1" 3306 1000
            }
        } elseif (Test-Path "C:\xampp\mysql\bin\mysqld.exe") {
            Write-Host "[INFO] Menyalakan MariaDB XAMPP..." -ForegroundColor Yellow
            Start-Process "C:\xampp\mysql\bin\mysqld.exe" -ArgumentList '--defaults-file="C:\xampp\mysql\bin\my.ini"', "--standalone" -WindowStyle Minimized
            Start-Sleep -Seconds 3
            $mysqlCheck = Test-TcpPort "127.0.0.1" 3306 1000
        }
    }

    if ($mysqlCheck) {
        Write-Host "[OK] MariaDB / MySQL aktif di port 3306." -ForegroundColor Green
    } else {
        Write-Host "[PERINGATAN] MariaDB / MySQL (port 3306) belum aktif!" -ForegroundColor Yellow
        Write-Host "Silakan nyalakan MariaDB Service / Laragon / XAMPP terlebih dahulu." -ForegroundColor Yellow
        Write-Host ""
    }
}

# 3. Deteksi IPv4 LAN/Wi-Fi Aktif
$lanIPs = Get-NetIPAddress -AddressFamily IPv4 | Where-Object {
    $_.IPAddress -notlike "127.*" -and
    $_.IPAddress -notlike "169.254.*" -and
    $_.InterfaceAlias -notmatch "vEthernet|WSL|Loopback|VirtualBox|VMware" -and
    $_.PrefixOrigin -ne "WellKnown"
} | Select-Object -ExpandProperty IPAddress

$PrimaryIP = if ($lanIPs) { ($lanIPs | Select-Object -First 1) } else { "127.0.0.1" }

# 4. Deteksi otomatis PHP 8.3+ (CBT-Tools -> Laragon -> WinGet semua profil -> Program Files -> PATH)
function Resolve-Php83Dir {
    $dirs = @()

    if (Test-Path "C:\CBT-Tools\php83\php.exe") {
        $dirs += "C:\CBT-Tools\php83"
    }

    if (Test-Path "C:\laragon\bin\php") {
        $dirs += Get-ChildItem "C:\laragon\bin\php" -Directory |
            Where-Object { $_.Name -match "php-8\.[3-9]" } |
            Sort-Object Name -Descending |
            Select-Object -ExpandProperty FullName
    }

    $wingetRoots = @((Join-Path $env:LOCALAPPDATA "Microsoft\WinGet\Packages"))
    if (Test-Path "C:\Users") {
        $wingetRoots += Get-ChildItem "C:\Users" -Directory |
            ForEach-Object { Join-Path $_.FullName "AppData\Local\Microsoft\WinGet\Packages" }
    }
    foreach ($wr in ($wingetRoots | Select-Object -Unique)) {
        if (Test-Path $wr) {
            $dirs += Get-ChildItem $wr -Directory -Filter "PHP.PHP.8.*" |
                Sort-Object Name -Descending |
                ForEach-Object {
                    $exe = Get-ChildItem $_.FullName -Recurse -Filter "php.exe" | Select-Object -First 1
                    if ($exe) { $exe.DirectoryName }
                }
        }
    }

    foreach ($p in @("C:\Program Files\PHP", "C:\php", "C:\tools\php")) {
        if (Test-Path $p) {
            $exe = Get-ChildItem $p -Recurse -Filter "php.exe" | Select-Object -First 1
            if ($exe) { $dirs += $exe.DirectoryName }
        }
    }

    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($cmd) {
        $realBin = (& $cmd.Source -r "echo PHP_BINARY;" 2>$null)
        if ($realBin -and (Test-Path $realBin)) { $dirs += (Split-Path -Parent $realBin) }
    }

    foreach ($d in ($dirs | Where-Object { $_ } | Select-Object -Unique)) {
        $exe = Join-Path $d "php.exe"
        if (Test-Path $exe) {
            $ver = (& $exe -r "echo PHP_VERSION_ID;" 2>$null)
            if ($ver -match '^\d+$' -and [int]$ver -ge 80300) { return $d }
        }
    }
    return $null
}

$PhpBinDir = Resolve-Php83Dir
if (-not $PhpBinDir) {
    Write-Host "[ERROR] PHP 8.3+ tidak ditemukan! Jalankan SETUP_WINDOWS11.bat terlebih dahulu." -ForegroundColor Red
    Pause
    exit 1
}
$PathPrefix = "`$env:PATH = '$PhpBinDir;' + `$env:PATH; "
Write-Host "[OK] Menggunakan PHP 8.3+: $PhpBinDir" -ForegroundColor Green

# 5. Cek apakah port Laravel sudah aktif (cegah double launch saat diklik 2x)
$hasBuiltAssets = Test-Path (Join-Path $BackendDir "public\build\manifest.json")
$runViteDev = $DevAssets -or (-not $hasBuiltAssets)

if (Test-TcpPort "127.0.0.1" $Port 800) {
    Write-Host "[OK] Server sudah aktif di port $Port (tidak perlu membuka jendela ganda)." -ForegroundColor Green
} else {
    Write-Host "[1] Menjalankan Laravel Server (0.0.0.0:$Port)..." -ForegroundColor Cyan
    Start-Process powershell -ArgumentList "-NoExit", "-Command", "${PathPrefix}Set-Location '$BackendDir'; `$Host.UI.RawUI.WindowTitle='CBT - Laravel Server ($Port)'; php artisan serve --host=0.0.0.0 --port=$Port"

    Write-Host "[2] Menjalankan Laravel Scheduler (Auto-Submit Expired)..." -ForegroundColor Cyan
    Start-Process powershell -ArgumentList "-NoExit", "-Command", "${PathPrefix}Set-Location '$BackendDir'; `$Host.UI.RawUI.WindowTitle='CBT - Scheduler'; php artisan schedule:work"

    if ($runViteDev) {
        Write-Host "[3] Menjalankan Vite Dev Server (Tailwind & Assets)..." -ForegroundColor Cyan
        Start-Process powershell -ArgumentList "-NoExit", "-Command", "Set-Location '$BackendDir'; `$Host.UI.RawUI.WindowTitle='CBT - Vite Assets'; npm.cmd run dev -- --host"
    }
}

# 6. Tampilkan Ringkasan Alamat Akses
Write-Host ""
Write-Host "=====================================================" -ForegroundColor Green
Write-Host " SEMUA SERVICE BERHASIL DIJALANKAN!                  " -ForegroundColor Green
Write-Host "=====================================================" -ForegroundColor Green
Write-Host ""
Write-Host "Akses Web (Browser Laptop):" -ForegroundColor White
Write-Host "  -> Login Panel  : http://127.0.0.1:$Port/login" -ForegroundColor Yellow
Write-Host "  -> Portal Murid : http://127.0.0.1:$Port/ujian/masuk" -ForegroundColor Yellow
Write-Host "  -> Docs API     : http://127.0.0.1:$Port/docs/api" -ForegroundColor Gray
Write-Host ""
Write-Host "Konfigurasi Server di Flutter Mobile:" -ForegroundColor White
Write-Host "  -> Android Emulator : http://10.0.2.2:$Port" -ForegroundColor Yellow
Write-Host "  -> HP Android Fisik : http://${PrimaryIP}:$Port" -ForegroundColor Green

if ($lanIPs.Count -gt 1) {
    Write-Host "  -> IP Alternatif    : $($lanIPs -join ', ')" -ForegroundColor Gray
}

Write-Host ""
Write-Host "Tips: Pastikan HP & Laptop di satu Wi-Fi yang sama untuk akses LAN." -ForegroundColor DarkGray
Write-Host ""

if (-not $NoBrowser) {
    Start-Sleep -Seconds 2
    Start-Process "http://127.0.0.1:$Port/login"
}
