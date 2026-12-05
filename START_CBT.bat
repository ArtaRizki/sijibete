@echo off
title CBT Sekolah - Jalankan Server Lokal
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0start-dev.ps1"
