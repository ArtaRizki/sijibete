@echo off
setlocal
title CBT Sekolah - Matikan Server Lokal

if not exist "%~dp0scripts\stop-cbt.ps1" (
    echo [ERROR] File 'scripts\stop-cbt.ps1' tidak ditemukan!
    pause
    exit /b 1
)

cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\stop-cbt.ps1"
if "%~1"=="--nopause" exit /b %errorLevel%
pause
exit /b %errorLevel%
