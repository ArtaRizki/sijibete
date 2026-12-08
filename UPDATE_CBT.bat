@echo off
setlocal
title CBT Sekolah - Update Versi Terbaru

if not exist "%~dp0scripts\update-cbt.ps1" (
    echo [ERROR] File 'scripts\update-cbt.ps1' tidak ditemukan!
    pause
    exit /b 1
)

cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\update-cbt.ps1"
set "EXIT_CODE=%errorLevel%"
echo.
if %EXIT_CODE% neq 0 (
    echo [PERHATIAN] Proses update terhenti dengan kode %EXIT_CODE%.
)
if "%~1"=="--nopause" exit /b %EXIT_CODE%
pause
exit /b %EXIT_CODE%
