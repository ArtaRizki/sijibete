@echo off
setlocal
title CBT Sekolah - Jalankan Server Lokal

if not exist "%~dp0start-dev.ps1" (
    echo [ERROR] File 'start-dev.ps1' tidak ditemukan! Pastikan ZIP sudah diekstrak.
    pause
    exit /b 1
)

cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0start-dev.ps1"
