@echo off
setlocal
title CBT Sekolah - Auto Setup Windows 11

:: Pastikan ZIP sudah diekstrak terlebih dahulu
if not exist "%~dp0setup-windows11.ps1" (
    echo [ERROR] File 'setup-windows11.ps1' tidak ditemukan di folder ini!
    echo Jika Anda membuka file ini langsung dari dalam file ZIP, silakan klik kanan ZIP
    echo lalu pilih 'Extract All...' terlebih dahulu, baru jalankan SETUP_WINDOWS11.bat.
    echo.
    pause
    exit /b 1
)

:: Auto-elevate ke Administrator secara aman (tahan spasi & tanda petik di nama folder)
net session >nul 2>&1
if %errorLevel% neq 0 (
    echo Meminta izin Administrator untuk instalasi otomatis...
    set "CBT_SELF_BAT=%~f0"
    powershell -NoProfile -Command "Start-Process -FilePath $env:CBT_SELF_BAT -Verb RunAs"
    exit /b
)

cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0setup-windows11.ps1"
set "EXIT_CODE=%errorLevel%"
echo.
if %EXIT_CODE% neq 0 (
    echo [PERHATIAN] Setup selesai dengan error ^(kode %EXIT_CODE%^).
    echo Cek file 'setup-windows11.log' di folder ini untuk detailnya.
)
pause
exit /b %EXIT_CODE%
