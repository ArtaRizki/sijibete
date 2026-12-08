@echo off
setlocal EnableDelayedExpansion
title CBT Sekolah - Cek Alamat IP Akses Perangkat Lain
color 0B

echo =================================================================
echo        CBT SEKOLAH - ALAMAT IP AKSES DARI PERANGKAT LAIN
echo =================================================================
echo.

:: Cek status server port 8000
set "PORT_STATUS=TIDAK_AKTIF"
for /f "tokens=2" %%a in ('netstat -ano ^| findstr ":8000 " ^| findstr "LISTENING"') do (
    set "BIND_ADDR=%%a"
    if "!BIND_ADDR:~0,9!"=="127.0.0.1" (
        if not "!PORT_STATUS!"=="PUBLIC" set "PORT_STATUS=LOCALHOST"
    ) else (
        set "PORT_STATUS=PUBLIC"
    )
)

if "%PORT_STATUS%"=="PUBLIC" (
    echo [STATUS SERVER] AKTIF ^(0.0.0.0:8000^) - Siap diakses perangkat lain!
) else if "%PORT_STATUS%"=="LOCALHOST" (
    echo [PERINGATAN] Server berjalan di 127.0.0.1:8000 saja!
    echo              Perangkat lain TIDAK bisa masuk jika pakai 127.0.0.1.
    echo              Jalankan ulang dengan:
    echo              php artisan serve --host=0.0.0.0 --port=8000
) else (
    echo [INFO] Port 8000 belum aktif. Jalankan server terlebih dahulu:
    echo        cd /d "%~dp0backend-laravel"
    echo        C:\CBT-Tools\php83\php.exe artisan serve --host=0.0.0.0 --port=8000
)

echo.
echo -----------------------------------------------------------------
echo Daftar IP Laptop ini ^(pilih yang satu jaringan Wi-Fi / LAN^):
echo -----------------------------------------------------------------

powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "$nics = [System.Net.NetworkInformation.NetworkInterface]::GetAllNetworkInterfaces() | Where-Object { $_.OperationalStatus -eq 'Up' -and $_.NetworkInterfaceType -ne 'Loopback' }; " ^
  "$found = $false; " ^
  "foreach ($nic in $nics) { " ^
  "  $ips = $nic.GetIPProperties().UnicastAddresses | Where-Object { $_.Address.AddressFamily -eq 'InterNetwork' -and $_.Address.IPAddressToString -notlike '169.254.*' }; " ^
  "  foreach ($ip in $ips) { " ^
  "    $found = $true; " ^
  "    $addr = $ip.Address.IPAddressToString; " ^
  "    Write-Host ('  [' + $nic.Name + '] -> ' + $addr) -ForegroundColor Green; " ^
  "    Write-Host ('     Portal Murid : http://' + $addr + ':8000/ujian/masuk'); " ^
  "    Write-Host ('     Panel Guru   : http://' + $addr + ':8000/login'); " ^
  "    Write-Host ''; " ^
  "  } " ^
  "} " ^
  "if (-not $found) { Write-Host '  Tidak ada koneksi Wi-Fi/LAN aktif yang terdeteksi.' -ForegroundColor Yellow }"

echo -----------------------------------------------------------------
echo Catatan: Pastikan HP/laptop lain terhubung ke Wi-Fi / Hotspot
echo          yang SAMA dengan laptop ini.
echo =================================================================
echo.
if "%~1"=="--nopause" exit /b 0
pause
