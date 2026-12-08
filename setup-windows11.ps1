# ==============================================================================
# CBT Sekolah - Automated Setup untuk Windows 11 Kosongan (Hardened Edition)
# Otomatis install: VC++ Redistributable, Git, PHP 8.3 (winget / fallback ZIP),
# Composer, Node.js LTS, MariaDB Server (dengan fallback SQLite jika terblokir),
# konfigurasi php.ini + SSL CA + verifikasi php -m, clone repo (resumable),
# migrasi aman (idempotent), build aset Vite, firewall LAN, & jalankan server.
#
# Cara pakai: Klik 2x file SETUP_WINDOWS11.bat
# Log tersimpan otomatis di: setup-windows11.log
# ==============================================================================

param(
    [string]$RepoUrl = "https://github.com/ArtaRizki/sijibete.git",
    [string]$InstallDir = "",
    [int]$Port = 8000,
    [switch]$FreshDatabase,
    [switch]$SkipRun
)

# PENTING: Di PowerShell 5.1, jangan gunakan "Stop" global karena output stderr normal
# dari git/composer/npm akan dianggap terminating error. Kita cek $LASTEXITCODE secara eksplisit.
$ErrorActionPreference = "Continue"
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

$ScriptRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$LogPath = Join-Path $ScriptRoot "setup-windows11.log"
try { Start-Transcript -Path $LogPath -Force | Out-Null } catch {}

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
    $extra = @(
        "C:\CBT-Tools\php83",
        "C:\Program Files\Git\cmd",
        "C:\Program Files\nodejs"
    ) | Where-Object { Test-Path $_ }
    $parts = @($extra + ($machinePath -split ';') + ($userPath -split ';')) |
        Where-Object { $_ -and $_.Trim() -ne "" } |
        Select-Object -Unique
    $env:PATH = ($parts -join ";")
}

function Add-MachinePathEntry([string]$Dir) {
    if (-not $Dir -or -not (Test-Path $Dir)) { return }
    try {
        $current = [Environment]::GetEnvironmentVariable("Path", "Machine")
        $entries = ($current -split ';') | Where-Object { $_ -and $_.Trim() -ne "" }
        $exists = $entries | Where-Object { $_.TrimEnd('\').ToLowerInvariant() -eq $Dir.TrimEnd('\').ToLowerInvariant() }
        if (-not $exists) {
            $newPath = (($entries + $Dir) -join ';')
            [Environment]::SetEnvironmentVariable("Path", $newPath, "Machine")
            Write-Ok "Menambahkan ke System PATH permanen: $Dir"
        }
    } catch {
        Write-Warn "Tidak bisa menyimpan ke System PATH ($Dir), tetap lanjut dengan session PATH."
    }
    if (-not (($env:PATH -split ';') -contains $Dir)) {
        $env:PATH = "$Dir;" + $env:PATH
    }
}

function Invoke-NativeWithRetry {
    param(
        [Parameter(Mandatory = $true)][string]$FilePath,
        [string[]]$ArgumentList = @(),
        [int]$MaxAttempts = 1,
        [int]$DelaySeconds = 4,
        [string]$Label = ""
    )
    for ($attempt = 1; $attempt -le $MaxAttempts; $attempt++) {
        if ($MaxAttempts -gt 1 -and $attempt -gt 1) {
            Write-Warn "Mengulang $Label (percobaan $attempt/$MaxAttempts)..."
            Start-Sleep -Seconds $DelaySeconds
        }
        $global:LASTEXITCODE = 0
        & $FilePath @ArgumentList
        if ($LASTEXITCODE -eq 0) {
            return $true
        }
        Write-Warn "$Label keluar dengan kode $LASTEXITCODE."
    }
    return $false
}

function Test-TcpPort([string]$HostName, [int]$TargetPort, [int]$TimeoutMs = 1000) {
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

function Wait-TcpPort([string]$HostName, [int]$TargetPort, [int]$MaxSeconds = 30) {
    for ($i = 1; $i -le $MaxSeconds; $i++) {
        if (Test-TcpPort $HostName $TargetPort 800) { return $true }
        Start-Sleep -Seconds 1
    }
    return $false
}

function Install-WingetPkg([string]$Id, [string]$Label, [string]$OverrideArgs = "") {
    if (-not (Get-Command winget -ErrorAction SilentlyContinue)) {
        Write-Warn "winget tidak tersedia, lewati $Label via winget."
        return $false
    }
    Write-Host "    Memasang $Label ($Id)..." -ForegroundColor White
    $args = @(
        "install", "--id", $Id, "--exact", "--source", "winget", "--silent",
        "--accept-package-agreements", "--accept-source-agreements",
        "--disable-interactivity"
    )
    if ($OverrideArgs -ne "") {
        $args += @("--override", $OverrideArgs)
    }
    $global:LASTEXITCODE = 0
    & winget @args
    $code = $LASTEXITCODE
    Refresh-SessionPath
    # 0 = sukses, -1978335189 (0x8A15002B) = sudah terpasang versi terbaru
    if ($code -eq 0 -or $code -eq -1978335189) {
        return $true
    }
    Write-Warn "winget mengembalikan kode $code untuk $Id (akan dicek verifikasi/fallback)."
    return $false
}

function Download-FileSafe([string]$Url, [string]$OutFile) {
    $dir = Split-Path -Parent $OutFile
    if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Force -Path $dir | Out-Null }

    if (Get-Command curl.exe -ErrorAction SilentlyContinue) {
        foreach ($ipFlag in @("-4", "")) {
            $args = @("-fsSL", "--retry", "3", "--connect-timeout", "20", "-o", $OutFile, $Url)
            if ($ipFlag -ne "") { $args = @($ipFlag) + $args }
            $global:LASTEXITCODE = 0
            & curl.exe @args
            if ($LASTEXITCODE -eq 0 -and (Test-Path $OutFile) -and (Get-Item $OutFile).Length -gt 1000) {
                return
            }
        }
    }
    Invoke-WebRequest -Uri $Url -OutFile $OutFile -UseBasicParsing -ErrorAction Stop
}

function Find-Php83Exe {
    $candidates = @()

    # 1. Lokasi portable CBT-Tools & Laragon PHP 8.3+
    if (Test-Path "C:\CBT-Tools\php83\php.exe") {
        $candidates += "C:\CBT-Tools\php83\php.exe"
    }
    if (Test-Path "C:\laragon\bin\php") {
        $candidates += Get-ChildItem "C:\laragon\bin\php" -Directory -ErrorAction SilentlyContinue |
            Where-Object { $_.Name -match "php-8\.[3-9]" } |
            Sort-Object Name -Descending |
            ForEach-Object { Join-Path $_.FullName "php.exe" }
    }

    # 2. WinGet PHP 8.3/8.4 di profil saat ini maupun profil user lain (Admin vs Standard)
    $wingetRoots = @((Join-Path $env:LOCALAPPDATA "Microsoft\WinGet\Packages"))
    if (Test-Path "C:\Users") {
        $wingetRoots += Get-ChildItem "C:\Users" -Directory -ErrorAction SilentlyContinue |
            ForEach-Object { Join-Path $_.FullName "AppData\Local\Microsoft\WinGet\Packages" }
    }
    foreach ($wr in ($wingetRoots | Select-Object -Unique)) {
        if (Test-Path $wr) {
            $candidates += Get-ChildItem $wr -Directory -Filter "PHP.PHP.8.*" -ErrorAction SilentlyContinue |
                Sort-Object Name -Descending |
                ForEach-Object {
                    Get-ChildItem $_.FullName -Recurse -Filter "php.exe" -ErrorAction SilentlyContinue |
                        Select-Object -First 1 -ExpandProperty FullName
                }
        }
    }

    # 3. Lokasi standar Program Files / C:\php
    foreach ($root in @("C:\Program Files\PHP", "C:\php", "C:\tools\php")) {
        if (Test-Path $root) {
            $candidates += Get-ChildItem $root -Recurse -Filter "php.exe" -ErrorAction SilentlyContinue |
                Select-Object -ExpandProperty FullName
        }
    }

    # 4. PATH aktif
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
            if ($ver -match '^\d+$' -and [int]$ver -ge 80300) {
                return $exe
            }
        } catch {}
    }

    return $null
}

function Install-Php83DirectFallback {
    Write-Warn "Mencoba unduh langsung PHP 8.3 resmi (ZIP portable) ke C:\CBT-Tools\php83 ..."
    $targetDir = "C:\CBT-Tools\php83"
    $tmpJson = Join-Path $env:TEMP "php_releases.json"
    $tmpZip = Join-Path $env:TEMP "php83_win64.zip"

    Download-FileSafe "https://windows.php.net/downloads/releases/releases.json" $tmpJson
    $rel = Get-Content -Raw -Path $tmpJson | ConvertFrom-Json
    $php83 = $rel.'8.3'
    if (-not $php83) { throw "Metadata PHP 8.3 tidak ditemukan di windows.php.net." }

    # Pilih paket TS x64 VS16
    $zipName = $null
    foreach ($prop in $php83.PSObject.Properties) {
        if ($prop.Name -match '^ts-vs16-x64$' -and $prop.Value.zip.path) {
            $zipName = $prop.Value.zip.path
            break
        }
    }
    if (-not $zipName) {
        throw "Paket ZIP PHP 8.3 x64 VS16 tidak ditemukan di releases.json."
    }

    $zipUrl = "https://windows.php.net/downloads/releases/$zipName"
    Write-Host "    Mengunduh $zipUrl ..." -ForegroundColor White
    Download-FileSafe $zipUrl $tmpZip

    if (Test-Path $targetDir) { Remove-Item -Recurse -Force $targetDir }
    New-Item -ItemType Directory -Force -Path $targetDir | Out-Null
    Expand-Archive -Path $tmpZip -DestinationPath $targetDir -Force
    Remove-Item -Force $tmpZip, $tmpJson -ErrorAction SilentlyContinue

    return (Join-Path $targetDir "php.exe")
}

function Find-MysqlClientExe {
    $candidates = @()

    # 1. Ekstrak folder bin langsung dari Windows Service MariaDB/MySQL
    try {
        $svcs = Get-CimInstance Win32_Service -ErrorAction SilentlyContinue |
            Where-Object { $_.Name -match "^(MariaDB|MySQL)" -and $_.PathName }
        foreach ($s in $svcs) {
            if ($s.PathName -match '"([^"]+)"' -or $s.PathName -match '^([^\s]+)') {
                $binDir = Split-Path -Parent $Matches[1]
                foreach ($name in @("mariadb.exe", "mysql.exe")) {
                    $p = Join-Path $binDir $name
                    if (Test-Path $p) { $candidates += $p }
                }
            }
        }
    } catch {}

    # 2. Lokasi instalasi umum Windows
    foreach ($base in @(
        "C:\Program Files\MariaDB*",
        "C:\Program Files (x86)\MariaDB*",
        "C:\Program Files\MySQL\MySQL Server*",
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

    # 3. PATH aktif
    foreach ($name in @("mariadb", "mysql")) {
        $cmd = Get-Command $name -ErrorAction SilentlyContinue
        if ($cmd) { $candidates += $cmd.Source }
    }

    return ($candidates | Where-Object { $_ -and (Test-Path $_) } | Select-Object -Unique | Select-Object -First 1)
}

function Set-IniOrEnvLine([string]$Content, [string]$Pattern, [string]$ReplacementLine) {
    $evaluator = [System.Text.RegularExpressions.MatchEvaluator]{ param($m) $ReplacementLine }
    if ([regex]::IsMatch($Content, $Pattern)) {
        return [regex]::Replace($Content, $Pattern, $evaluator)
    }
    return ($Content.TrimEnd("`r", "`n") + "`n" + $ReplacementLine + "`n")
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
    if ($null -eq $content) { $content = "" }

    # Aktifkan extension_dir = "ext"
    if ($content -match '(?m)^;\s*extension_dir\s*=\s*"ext"\s*$') {
        $content = Set-IniOrEnvLine $content '(?m)^;\s*extension_dir\s*=\s*"ext"\s*$' 'extension_dir = "ext"'
    } elseif ($content -notmatch '(?m)^extension_dir\s*=\s*"?ext"?') {
        $content = Set-IniOrEnvLine $content '(?m)^extension_dir\s*=.*$' 'extension_dir = "ext"'
    }

    # Aktifkan seluruh ekstensi PHP yang dibutuhkan Laravel 13 + Excel + GD + SQLite
    $requiredExts = @(
        "curl", "exif", "fileinfo", "gd", "intl", "mbstring",
        "mysqli", "openssl", "pdo_mysql", "pdo_sqlite", "sqlite3", "zip"
    )
    foreach ($ext in $requiredExts) {
        $commented = "(?m)^;\s*extension\s*=\s*(php_)?$ext(\.dll)?\s*$"
        $enabled = "(?m)^extension\s*=\s*(php_)?$ext(\.dll)?\s*$"
        if ($content -match $commented) {
            $content = Set-IniOrEnvLine $content $commented "extension=$ext"
        } elseif ($content -notmatch $enabled) {
            $content = $content.TrimEnd("`r", "`n") + "`nextension=$ext`n"
        }
    }

    # Gunakan forward slash untuk CA bundle agar aman di semua parser php.ini
    $caForward = $cacertPath.Replace('\', '/')
    $settings = [ordered]@{
        "curl.cainfo"         = "`"$caForward`""
        "openssl.cafile"      = "`"$caForward`""
        "memory_limit"        = "512M"
        "upload_max_filesize" = "16M"
        "post_max_size"       = "20M"
        "max_execution_time"  = "120"
    }
    foreach ($k in $settings.Keys) {
        $val = $settings[$k]
        $keyRegex = [regex]::Escape($k)
        $content = Set-IniOrEnvLine $content "(?m)^;?\s*$keyRegex\s*=.*$" "$k = $val"
    }

    [System.IO.File]::WriteAllText($iniPath, $content, [System.Text.UTF8Encoding]::new($false))

    # Verifikasi nyata via php -m
    $loadedMods = (& $PhpExe -m 2>$null) | ForEach-Object { $_.Trim().ToLowerInvariant() }
    $missing = @("curl", "fileinfo", "gd", "intl", "mbstring", "openssl", "pdo_mysql", "pdo_sqlite", "zip") |
        Where-Object { $loadedMods -notcontains $_ }
    if ($missing.Count -gt 0) {
        Write-Warn "Beberapa ekstensi PHP belum terdeteksi di 'php -m': $($missing -join ', '). Cek $iniPath."
    } else {
        Write-Ok "Konfigurasi php.ini & verifikasi 'php -m' (semua ekstensi wajib aktif) lulus!"
    }
}

try {
    Clear-Host
    Write-Host "=================================================================" -ForegroundColor Cyan
    Write-Host "     CBT SEKOLAH - AUTO SETUP WINDOWS 11 (HARDENED EDITION)      " -ForegroundColor Cyan
    Write-Host "=================================================================" -ForegroundColor Cyan
    Write-Host "  Log proses otomatis dicatat ke: $LogPath" -ForegroundColor DarkGray

    Refresh-SessionPath

    if (Get-Command winget -ErrorAction SilentlyContinue) {
        Write-Host "    Memperbarui katalog sumber winget..." -ForegroundColor DarkGray
        & winget source update --name winget --accept-source-agreements *> $null
    } else {
        Write-Warn "winget tidak ditemukan; skrip akan mencoba memanfaatkan tool terpasang & fallback langsung."
    }

    # 1. Visual C++ Redistributable & Git
    Write-Step "[1/8] Memeriksa Visual C++ Redistributable & Git..."
    Install-WingetPkg "Microsoft.VCRedist.2015+.x64" "Visual C++ Redistributable (x64)" | Out-Null

    if (-not (Get-Command git -ErrorAction SilentlyContinue)) {
        Install-WingetPkg "Git.Git" "Git" | Out-Null
        Refresh-SessionPath
    }
    if (-not (Get-Command git -ErrorAction SilentlyContinue) -and (Test-Path "C:\Program Files\Git\cmd\git.exe")) {
        $env:PATH = "C:\Program Files\Git\cmd;" + $env:PATH
    }
    if (Get-Command git -ErrorAction SilentlyContinue) {
        Write-Ok "Git siap ($(git --version))."
    } else {
        Write-Warn "Git belum terdeteksi (tetap lanjut jika folder proyek sudah diekstrak dari ZIP)."
    }

    # 2. PHP 8.3+ (WinGet -> Fallback langsung ZIP windows.php.net)
    Write-Step "[2/8] Memeriksa PHP 8.3+..."
    $phpExe = Find-Php83Exe
    if (-not $phpExe) {
        Install-WingetPkg "PHP.PHP.8.3" "PHP 8.3" | Out-Null
        $phpExe = Find-Php83Exe
    }
    if (-not $phpExe) {
        $phpExe = Install-Php83DirectFallback
    }
    if (-not $phpExe -or -not (Test-Path $phpExe)) {
        throw "PHP 8.3 gagal dipasang baik via winget maupun unduh ZIP langsung."
    }
    $phpDir = Split-Path -Parent $phpExe
    Add-MachinePathEntry $phpDir
    Write-Ok "PHP siap: $phpExe ($(& $phpExe -r 'echo PHP_VERSION;'))"
    Configure-PhpIni $phpExe

    # 3. Composer (composer.phar resmi di samping php.exe)
    Write-Step "[3/8] Memeriksa Composer..."
    $composerPhar = Join-Path $phpDir "composer.phar"
    $composerBat = Join-Path $phpDir "composer.bat"
    if (-not (Test-Path $composerPhar)) {
        Write-Host "    Mengunduh composer.phar resmi..." -ForegroundColor White
        Download-FileSafe "https://getcomposer.org/download/latest-stable/composer.phar" $composerPhar
    }
    $batContent = "@echo off`r`n`"%~dp0php.exe`" `"%~dp0composer.phar`" %*`r`n"
    [System.IO.File]::WriteAllText($composerBat, $batContent, [System.Text.Encoding]::ASCII)
    Write-Ok "Composer siap di $composerBat"

    # 4. Node.js LTS & npm.cmd
    Write-Step "[4/8] Memeriksa Node.js LTS & npm..."
    if (-not (Get-Command node -ErrorAction SilentlyContinue)) {
        Install-WingetPkg "OpenJS.NodeJS.LTS" "Node.js LTS" | Out-Null
        Refresh-SessionPath
    }
    if (-not (Get-Command node -ErrorAction SilentlyContinue) -and (Test-Path "C:\Program Files\nodejs\node.exe")) {
        Add-MachinePathEntry "C:\Program Files\nodejs"
    }
    if (-not (Get-Command node -ErrorAction SilentlyContinue)) {
        throw "Node.js tidak ditemukan setelah instalasi. Tutup jendela ini lalu jalankan ulang SETUP_WINDOWS11.bat."
    }
    $npmExe = if (Test-Path "C:\Program Files\nodejs\npm.cmd") {
        "C:\Program Files\nodejs\npm.cmd"
    } elseif (Get-Command npm.cmd -ErrorAction SilentlyContinue) {
        (Get-Command npm.cmd).Source
    } else {
        "npm"
    }
    Write-Ok "Node.js siap ($(node -v)) & npm ($(& $npmExe -v))."

    # 5. MariaDB / MySQL Server (dengan tunggu 30 detik, Automatic startup, & fallback SQLite)
    Write-Step "[5/8] Memeriksa Database MariaDB / MySQL (Port 3306)..."
    $defaultDbPass = "cbtpassword123"
    $dbMode = "mysql"
    $workingDbPass = ""
    $mysqlExe = $null

    $port3306Open = Test-TcpPort "127.0.0.1" 3306 1000
    if (-not $port3306Open) {
        $dbSvc = Get-Service -ErrorAction SilentlyContinue | Where-Object { $_.Name -match "^(MariaDB|MySQL)" } | Select-Object -First 1
        if ($dbSvc) {
            Write-Host "    Menyalakan service $($dbSvc.Name)..." -ForegroundColor White
            Set-Service -Name $dbSvc.Name -StartupType Automatic -ErrorAction SilentlyContinue
            Start-Service -Name $dbSvc.Name -ErrorAction SilentlyContinue
            $port3306Open = Wait-TcpPort "127.0.0.1" 3306 25
        }
    }

    if (-not $port3306Open) {
        Install-WingetPkg "MariaDB.Server" "MariaDB Server" "SERVICENAME=MariaDB PASSWORD=$defaultDbPass PORT=3306 UTF8=1 /qn /norestart" | Out-Null
        $dbSvc = Get-Service -ErrorAction SilentlyContinue | Where-Object { $_.Name -match "^(MariaDB|MySQL)" } | Select-Object -First 1
        if ($dbSvc) {
            Set-Service -Name $dbSvc.Name -StartupType Automatic -ErrorAction SilentlyContinue
            if ($dbSvc.Status -ne "Running") {
                Start-Service -Name $dbSvc.Name -ErrorAction SilentlyContinue
            }
        }
        Write-Host "    Menunggu MariaDB siap di port 3306 (maks 30 detik)..." -ForegroundColor White
        $port3306Open = Wait-TcpPort "127.0.0.1" 3306 30
    }

    if ($port3306Open) {
        $mysqlExe = Find-MysqlClientExe
    }

    if ($port3306Open -and $mysqlExe) {
        Write-Ok "MariaDB / MySQL aktif di port 3306 (client: $mysqlExe)."

        # Uji koneksi root dengan password kosong maupun defaultDbPass
        $detectedPass = $null
        foreach ($candidatePass in @("", $defaultDbPass)) {
            $global:LASTEXITCODE = 0
            if ($candidatePass -eq "") {
                & $mysqlExe -h 127.0.0.1 -P 3306 -u root -e "SELECT 1;" *> $null
            } else {
                & $mysqlExe -h 127.0.0.1 -P 3306 -u root "-p$candidatePass" -e "SELECT 1;" *> $null
            }
            if ($LASTEXITCODE -eq 0) {
                $detectedPass = $candidatePass
                break
            }
        }

        if ($null -eq $detectedPass) {
            Write-Warn "Password root MySQL/MariaDB di laptop ini berbeda dari default."
            $detectedPass = Read-Host "Masukkan password user 'root' MariaDB/MySQL (kosongkan & Enter jika ingin pakai SQLite saja)"
            if ($detectedPass -eq "") {
                $dbMode = "sqlite"
            }
        }

        if ($dbMode -eq "mysql") {
            $workingDbPass = $detectedPass
            $createDbSql = "CREATE DATABASE IF NOT EXISTS cbt_sekolah CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
            $global:LASTEXITCODE = 0
            if ($workingDbPass -eq "") {
                & $mysqlExe -h 127.0.0.1 -P 3306 -u root -e $createDbSql
            } else {
                & $mysqlExe -h 127.0.0.1 -P 3306 -u root "-p$workingDbPass" -e $createDbSql
            }
            if ($LASTEXITCODE -ne 0) {
                Write-Warn "Gagal membuat database di MySQL/MariaDB; beralih ke mode SQLite agar setup tetap sukses!"
                $dbMode = "sqlite"
            } else {
                Write-Ok "Database MySQL 'cbt_sekolah' siap."
            }
        }
    } else {
        Write-Warn "MariaDB/MySQL belum tersedia di port 3306 -> otomatis menggunakan mode database SQLite lokal (zero-config, 100% fitur tetap jalan!)."
        $dbMode = "sqlite"
    }

    # 6. Siapkan Source Code (pakai folder lokal jika sudah ada, atau clone resumable)
    Write-Step "[6/8] Menyiapkan Source Code CBT Sekolah..."
    if (Test-Path (Join-Path $ScriptRoot "backend-laravel\artisan")) {
        $projectDir = $ScriptRoot
        Write-Ok "Menggunakan folder proyek lokal: $projectDir"
    } else {
        $projectDir = if ($InstallDir -ne "") { $InstallDir } else { Join-Path $ScriptRoot "cbt-sekolah" }
        if (-not (Test-Path (Join-Path $projectDir "backend-laravel\artisan"))) {
            # Bersihkan folder setengah jadi jika clone/download sebelumnya pernah putus di tengah
            if (Test-Path $projectDir) {
                Write-Warn "Menghapus folder tidak lengkap sebelumnya: $projectDir"
                Remove-Item -Recurse -Force $projectDir
            }

            $cloned = $false
            if (Get-Command git -ErrorAction SilentlyContinue) {
                Write-Host "    Cloning repository $RepoUrl ke $projectDir ..." -ForegroundColor White
                $cloned = Invoke-NativeWithRetry -FilePath "git" -ArgumentList @("-c", "http.schannelCheckRevoke=false", "clone", "-4", $RepoUrl, $projectDir) -MaxAttempts 2 -Label "git clone (IPv4)"
                if (-not $cloned) {
                    if (Test-Path $projectDir) { Remove-Item -Recurse -Force $projectDir }
                    $cloned = Invoke-NativeWithRetry -FilePath "git" -ArgumentList @("clone", $RepoUrl, $projectDir) -MaxAttempts 2 -Label "git clone"
                }
            }

            if (-not $cloned) {
                $zipUrl = ($RepoUrl -replace '\.git$', '') + "/archive/refs/heads/main.zip"
                $tmpZip = Join-Path $env:TEMP ("cbt-repo-" + (Get-Date -Format "yyyyMMddHHmmss") + ".zip")
                $tmpExtract = Join-Path $env:TEMP ("cbt-repo-" + (Get-Date -Format "yyyyMMddHHmmss"))
                Write-Host "    Mengunduh paket ZIP proyek langsung (tanpa Git): $zipUrl ..." -ForegroundColor White
                Download-FileSafe $zipUrl $tmpZip
                Expand-Archive -Path $tmpZip -DestinationPath $tmpExtract -Force
                $extractedArtisan = Get-ChildItem -Path $tmpExtract -Recurse -Filter "artisan" -ErrorAction SilentlyContinue |
                    Where-Object { $_.Directory.Name -eq "backend-laravel" } |
                    Select-Object -First 1
                if (-not $extractedArtisan) {
                    throw "Paket ZIP dari $zipUrl gagal diekstrak."
                }
                $extractedRoot = Split-Path -Parent $extractedArtisan.DirectoryName
                New-Item -ItemType Directory -Force -Path $projectDir | Out-Null
                Move-Item -Path (Join-Path $extractedRoot "*") -Destination $projectDir -Force
                Remove-Item -Path $tmpZip, $tmpExtract -Recurse -Force -ErrorAction SilentlyContinue
            }
        }
        Write-Ok "Repository siap di $projectDir"
    }

    $backendDir = Join-Path $projectDir "backend-laravel"
    Set-Location $backendDir

    # 7. Konfigurasi .env (regex-safe), Composer (retry), Migrasi (idempotent), & Vite Build
    Write-Step "[7/8] Install Dependensi Laravel, Migrasi Database & Build Frontend..."

    $envPath = Join-Path $backendDir ".env"
    if (-not (Test-Path $envPath)) {
        Copy-Item (Join-Path $backendDir ".env.example") $envPath -Force
    }

    $envText = Get-Content -Raw -Path $envPath
    if ($null -eq $envText) { $envText = "" }

    $formattedDbPass = if ($workingDbPass -eq "") {
        ""
    } else {
        '"' + $workingDbPass.Replace('\', '\\').Replace('"', '\"') + '"'
    }

    $envUpdates = [ordered]@{
        "APP_NAME"         = '"CBT Sekolah"'
        "APP_ENV"          = "local"
        "APP_DEBUG"        = "true"
        "APP_URL"          = "http://127.0.0.1:$Port"
        "APP_TIMEZONE"     = "Asia/Jakarta"
        "APP_LOCALE"       = "id"
        "APP_FAKER_LOCALE" = "id_ID"
        "SESSION_DRIVER"   = "file"
        "CACHE_STORE"      = "file"
        "QUEUE_CONNECTION" = "sync"
    }

    if ($dbMode -eq "sqlite") {
        $sqliteFile = Join-Path $backendDir "database\database.sqlite"
        if (-not (Test-Path $sqliteFile)) { New-Item -ItemType File -Path $sqliteFile -Force | Out-Null }
        $envUpdates["DB_CONNECTION"] = "sqlite"
        $envUpdates["DB_DATABASE"] = '"' + $sqliteFile.Replace('\', '/') + '"'
    } else {
        $envUpdates["DB_CONNECTION"] = "mysql"
        $envUpdates["DB_HOST"] = "127.0.0.1"
        $envUpdates["DB_PORT"] = "3306"
        $envUpdates["DB_DATABASE"] = "cbt_sekolah"
        $envUpdates["DB_USERNAME"] = "root"
        $envUpdates["DB_PASSWORD"] = $formattedDbPass
    }

    foreach ($k in $envUpdates.Keys) {
        $v = $envUpdates[$k]
        $kr = [regex]::Escape($k)
        $envText = Set-IniOrEnvLine $envText "(?m)^#?\s*$kr=.*$" "$k=$v"
    }
    [System.IO.File]::WriteAllText($envPath, $envText, [System.Text.UTF8Encoding]::new($false))
    Write-Ok "File backend-laravel/.env siap (Mode DB: $dbMode)."

    # Composer install dengan timeout diperpanjang & auto-retry
    $env:COMPOSER_PROCESS_TIMEOUT = "600"
    Write-Host "    Menjalankan composer install (mohon tunggu 1-3 menit)..." -ForegroundColor White
    $composerOk = Invoke-NativeWithRetry -FilePath $phpExe -ArgumentList @($composerPhar, "install", "--no-interaction", "--prefer-dist") -MaxAttempts 3 -DelaySeconds 5 -Label "composer install"
    if (-not $composerOk) { throw "composer install gagal setelah 3 percobaan. Periksa koneksi internet." }

    if ($envText -notmatch '(?m)^APP_KEY=base64:') {
        & $phpExe artisan key:generate --force
        if ($LASTEXITCODE -ne 0) { throw "php artisan key:generate gagal." }
    }

    & $phpExe artisan storage:link --force *> $null

    # Migrasi & Seeder Idempotent (tidak menghapus data jika sudah pernah terisi!)
    $hasExistingData = $false
    if (-not $FreshDatabase) {
        $checkScript = @'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try {
    echo (Illuminate\Support\Facades\Schema::hasTable('schools') && Illuminate\Support\Facades\DB::table('schools')->count() > 0) ? 'YES' : 'NO';
} catch (Throwable $e) {
    echo 'NO';
}
'@
        $checkOut = ($checkScript | & $phpExe 2>$null)
        if (($checkOut -join '').Trim() -eq "YES") { $hasExistingData = $true }
    }

    if ($hasExistingData) {
        Write-Ok "Data database sudah ada sebelumnya -> menjalankan migrasi aman tanpa menghapus data."
        & $phpExe artisan migrate --force
        if ($LASTEXITCODE -ne 0) { throw "php artisan migrate gagal." }
    } else {
        Write-Host "    Menjalankan migrasi database & data demo..." -ForegroundColor White
        & $phpExe artisan migrate:fresh --seed --force
        if ($LASTEXITCODE -ne 0) { throw "php artisan migrate:fresh --seed gagal." }

        & $phpExe artisan db:seed --class=CbtDemoExamSeeder --force
        if ($LASTEXITCODE -ne 0) { throw "CbtDemoExamSeeder gagal." }
    }

    # Sinkronkan tanggal jadwal demo CBT26X ke hari ini (bekerja untuk MySQL maupun SQLite!)
    $syncScript = @'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$today = date('Y-m-d');
$nextWeek = date('Y-m-d', strtotime('+7 days'));
$tokenExpires = date('Y-m-d H:i:s', strtotime('+7 days'));
Illuminate\Support\Facades\DB::table('exam_schedules')
    ->where('token', 'CBT26X')
    ->update([
        'exam_date' => $today,
        'start_time' => '00:00:00',
        'end_time' => '23:59:00',
        'token_expires_at' => $tokenExpires,
    ]);
Illuminate\Support\Facades\DB::table('exam_periods')
    ->where('id', 1)
    ->update(['start_date' => $today, 'end_date' => $nextWeek]);
echo 'SYNC_OK';
'@
    $syncOut = ($syncScript | & $phpExe 2>$null)
    if (($syncOut -join '').Trim() -eq 'SYNC_OK') {
        Write-Ok "Database siap & jadwal ujian demo CBT26X aktif untuk hari ini ($(Get-Date -Format 'yyyy-MM-dd'))."
    } else {
        Write-Warn "Database termigrasi, namun sinkronisasi tanggal CBT26X dilewati (bisa diubah di menu Jadwal Ujian)."
    }

    Write-Host "    Menjalankan npm install & npm run build..." -ForegroundColor White
    $npmInstallOk = Invoke-NativeWithRetry -FilePath $npmExe -ArgumentList @("install", "--prefer-offline", "--no-audit", "--no-fund") -MaxAttempts 2 -DelaySeconds 5 -Label "npm install"
    if (-not $npmInstallOk) { throw "npm install gagal." }

    $npmBuildOk = Invoke-NativeWithRetry -FilePath $npmExe -ArgumentList @("run", "build") -MaxAttempts 2 -DelaySeconds 3 -Label "npm run build"
    if (-not $npmBuildOk) { throw "npm run build gagal." }
    Write-Ok "Aset Tailwind + KaTeX + WYSIWYG berhasil di-build."

    # 8. Buka Firewall Private LAN & Jalankan Server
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
    Write-Host "  Mode Database: $dbMode" -ForegroundColor White
    Write-Host "  Login Panel  : http://127.0.0.1:$Port/login" -ForegroundColor Yellow
    Write-Host "  Portal Murid : http://127.0.0.1:$Port/ujian/masuk" -ForegroundColor Yellow
    Write-Host "  Super Admin  : admin@cbt.local / password" -ForegroundColor White
    Write-Host "  Admin Sekolah: adminsekolah@cbt.local / password" -ForegroundColor White
    Write-Host "  Guru / Walkel: guru@cbt.local / password" -ForegroundColor White
    Write-Host "  Murid Demo   : No. Absen 12121213 | Token CBT26X" -ForegroundColor White
    Write-Host ""
    Write-Host "  Untuk menjalankan lagi   : klik 2x START_CBT.bat (atau ikon Desktop)" -ForegroundColor Cyan
    Write-Host "  Untuk mematikan server   : klik 2x STOP_CBT.bat" -ForegroundColor Cyan
    Write-Host "  Untuk backup soal/nilai  : klik 2x BACKUP_DATA.bat" -ForegroundColor Cyan
    Write-Host "=================================================================" -ForegroundColor Green

    $shortcutScript = Join-Path $projectDir "scripts\create-shortcuts.ps1"
    if (Test-Path $shortcutScript) {
        try { & $shortcutScript -Silent } catch {}
    }

    if (-not $SkipRun) {
        Set-Location $projectDir
        & (Join-Path $projectDir "start-dev.ps1") -Port $Port -NoBrowser
        Start-Sleep -Seconds 3
        Start-Process "http://127.0.0.1:$Port/login"
    }
} catch {
    Write-Host ""
    Write-Host "=================================================================" -ForegroundColor Red
    Write-Host "  [GAGAL] Setup terhenti karena error berikut:" -ForegroundColor Red
    Write-Host "  $($_.Exception.Message)" -ForegroundColor Yellow
    Write-Host "  Detail lengkap tersimpan di: $LogPath" -ForegroundColor White
    Write-Host "  Tips: Anda aman menjalankan ulang SETUP_WINDOWS11.bat untuk melanjutkan." -ForegroundColor Cyan
    Write-Host "=================================================================" -ForegroundColor Red
    try { Stop-Transcript | Out-Null } catch {}
    exit 1
}

try { Stop-Transcript | Out-Null } catch {}
exit 0
