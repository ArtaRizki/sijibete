# ==============================================================================
# CBT Sekolah - Windows Localhost Development Launcher
# Simpan di: D:\Projects\cbt-sekolah\start-dev.ps1
# Cara jalankan: Klik kanan -> Run with PowerShell, atau ketik: .\start-dev.ps1
# ==============================================================================

$ErrorActionPreference = "SilentlyContinue"
$RootDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$BackendDir = Join-Path $RootDir "backend-laravel"
$Port = 8000

Clear-Host
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host "       CBT SEKOLAH - WINDOWS DEV LAUNCHER            " -ForegroundColor Cyan
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host ""

# 1. Validasi folder backend
if (-not (Test-Path (Join-Path $BackendDir "artisan"))) {
    Write-Host "[ERROR] Folder 'backend-laravel' atau file 'artisan' tidak ditemukan!" -ForegroundColor Red
    Write-Host "Pastikan proyek Laravel sudah diinisialisasi di: $BackendDir" -ForegroundColor Yellow
    Pause
    exit 1
}

# 2. Cek apakah MySQL (Port 3306) sudah berjalan
$mysqlCheck = Test-NetConnection -ComputerName 127.0.0.1 -Port 3306 -InformationLevel Quiet
if ($mysqlCheck) {
    Write-Host "[OK] MySQL terdeteksi aktif di port 3306." -ForegroundColor Green
} else {
    Write-Host "[PERINGATAN] MySQL (port 3306) belum aktif!" -ForegroundColor Yellow
    Write-Host "Silakan tekan 'Start All' di Laragon / nyalakan service MySQL terlebih dahulu." -ForegroundColor Yellow
    Write-Host ""
}

# 3. Deteksi IPv4 LAN/Wi-Fi Aktif (mengabaikan Loopback, APIPA, dan adapter virtual)
$lanIPs = Get-NetIPAddress -AddressFamily IPv4 | Where-Object {
    $_.IPAddress -notlike "127.*" -and
    $_.IPAddress -notlike "169.254.*" -and
    $_.InterfaceAlias -notmatch "vEthernet|WSL|Loopback|VirtualBox|VMware" -and
    $_.PrefixOrigin -ne "WellKnown"
} | Select-Object -ExpandProperty IPAddress

$PrimaryIP = if ($lanIPs) { ($lanIPs | Select-Object -First 1) } else { "127.0.0.1" }

# 4. Deteksi otomatis PHP 8.3+ (Laragon) agar Laravel 13 tidak bentrok dengan PHP 8.2 XAMPP
$PhpBinDir = Get-ChildItem "C:\laragon\bin\php" -Directory -ErrorAction SilentlyContinue |
    Where-Object { $_.Name -match "php-8\.[3-9]" } |
    Sort-Object Name -Descending |
    Select-Object -First 1 -ExpandProperty FullName

$PathPrefix = if ($PhpBinDir) { "`$env:PATH = '$PhpBinDir;' + `$env:PATH; " } else { "" }

# 5. Jalankan 3 Service di Jendela PowerShell Terpisah
Write-Host "[1/3] Menjalankan Laravel Server (0.0.0.0:$Port)..." -ForegroundColor Cyan
Start-Process powershell -ArgumentList "-NoExit", "-Command", "${PathPrefix}cd '$BackendDir'; `$Host.UI.RawUI.WindowTitle='CBT - Laravel Server ($Port)'; php artisan serve --host=0.0.0.0 --port=$Port"

Write-Host "[2/3] Menjalankan Vite Dev Server (Tailwind & Assets)..." -ForegroundColor Cyan
Start-Process powershell -ArgumentList "-NoExit", "-Command", "cd '$BackendDir'; `$Host.UI.RawUI.WindowTitle='CBT - Vite Assets'; npm run dev -- --host"

Write-Host "[3/3] Menjalankan Laravel Scheduler (Auto-Submit Expired)..." -ForegroundColor Cyan
Start-Process powershell -ArgumentList "-NoExit", "-Command", "${PathPrefix}cd '$BackendDir'; `$Host.UI.RawUI.WindowTitle='CBT - Scheduler'; php artisan schedule:work"

# 5. Tampilkan Ringkasan Alamat Akses
Write-Host ""
Write-Host "=====================================================" -ForegroundColor Green
Write-Host " SEMUA SERVICE BERHASIL DIJALANKAN!                  " -ForegroundColor Green
Write-Host "=====================================================" -ForegroundColor Green
Write-Host ""
Write-Host "Akses Web (Browser Laptop):" -ForegroundColor White
Write-Host "  -> http://127.0.0.1:$Port" -ForegroundColor Yellow
Write-Host "  -> Docs API: http://127.0.0.1:$Port/docs/api" -ForegroundColor Gray
Write-Host ""
Write-Host "Konfigurasi Server di Flutter Mobile:" -ForegroundColor White
Write-Host "  -> Android Emulator : http://10.0.2.2:$Port" -ForegroundColor Yellow
Write-Host "  -> HP Android Fisik : http://${PrimaryIP}:$Port" -ForegroundColor Green

if ($lanIPs.Count -gt 1) {
    Write-Host "  -> IP Alternatif    : $($lanIPs -join ', ')" -ForegroundColor Gray
}

Write-Host ""
Write-Host "Tips: Jika HP fisik belum bisa ping ke http://${PrimaryIP}:$Port," -ForegroundColor DarkGray
Write-Host "pastikan HP dan Laptop berada di satu Wi-Fi yang sama serta port $Port" -ForegroundColor DarkGray
Write-Host "sudah dibuka di Windows Firewall (profil Private)." -ForegroundColor DarkGray
Write-Host ""
Write-Host "Catatan Uji Beban (>15 HP serentak): Gunakan Nginx/Apache Laragon," -ForegroundColor DarkYellow
Write-Host "karena 'php artisan serve' di Windows bersifat single-threaded." -ForegroundColor DarkYellow
Write-Host ""
