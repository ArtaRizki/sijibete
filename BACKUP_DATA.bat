@echo off
setlocal
title CBT Sekolah - Backup Database dan Gambar

if not exist "%~dp0scripts\backup-data.ps1" (
    echo [ERROR] File 'scripts\backup-data.ps1' tidak ditemukan!
    pause
    exit /b 1
)

cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\backup-data.ps1"
set "EXIT_CODE=%errorLevel%"
if "%~1"=="--nopause" exit /b %EXIT_CODE%
pause
exit /b %EXIT_CODE%
