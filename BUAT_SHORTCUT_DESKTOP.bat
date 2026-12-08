@echo off
setlocal
title CBT Sekolah - Buat Shortcut Desktop

if not exist "%~dp0scripts\create-shortcuts.ps1" (
    echo [ERROR] File 'scripts\create-shortcuts.ps1' tidak ditemukan!
    pause
    exit /b 1
)

cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\create-shortcuts.ps1"
set "EXIT_CODE=%errorLevel%"
if "%~1"=="--nopause" exit /b %EXIT_CODE%
pause
exit /b %EXIT_CODE%
