@echo off
title CBT Sekolah - Auto Setup Windows 11
:: Auto-elevate ke Administrator agar winget & service MariaDB berjalan mulus
net session >nul 2>&1
if %errorLevel% neq 0 (
    echo Meminta izin Administrator untuk instalasi otomatis...
    powershell -NoProfile -Command "Start-Process -FilePath '%~f0' -Verb RunAs"
    exit /b
)

cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0setup-windows11.ps1"
echo.
pause
