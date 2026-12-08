param(
    [int]$Port = 8000
)

$ErrorActionPreference = "SilentlyContinue"
$RootDir = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
$Helpers = Join-Path (Split-Path -Parent $MyInvocation.MyCommand.Path) "cbt-helpers.ps1"
if (Test-Path $Helpers) { . $Helpers }

Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host "         CBT SEKOLAH - MATIKAN SERVER LOKAL          " -ForegroundColor Cyan
Write-Host "=====================================================" -ForegroundColor Cyan
Write-Host ""

$stoppedCount = 0
$escapedBackend = [Regex]::Escape((Join-Path $RootDir "backend-laravel"))

# 1. Cari proses PHP/PowerShell/Node milik CBT Sekolah (artisan serve, schedule:work, vite)
$procs = Get-CimInstance Win32_Process -ErrorAction SilentlyContinue | Where-Object {
    $cmd = $_.CommandLine
    if (-not $cmd) { return $false }
    $isCbtCommand = (
        $cmd -match "artisan\s+serve" -or
        $cmd -match "artisan\s+schedule:work" -or
        $cmd -match "CBT - Laravel Server" -or
        $cmd -match "CBT - Scheduler" -or
        $cmd -match "CBT - Vite Assets" -or
        ($cmd -match $escapedBackend -and $cmd -match "vite|npm")
    )
    return $isCbtCommand -and ($_.ProcessId -ne $PID)
}

foreach ($p in $procs) {
    try {
        Stop-Process -Id $p.ProcessId -Force -ErrorAction Stop
        Write-Host "[OK] Menghentikan proses ($($p.Name), PID $($p.ProcessId))." -ForegroundColor Green
        $stoppedCount++
    } catch {
        Write-Host "[INFO] Gagal menghentikan PID $($p.ProcessId): $($_.Exception.Message)" -ForegroundColor Yellow
    }
}

# 2. Pastikan tidak ada proses php/node tersisa di port target
$netLines = netstat -ano 2>$null | Select-String ":$Port\s+.*LISTENING\s+(\d+)$"
foreach ($match in $netLines) {
    $pidStr = $match.Matches[0].Groups[1].Value
    if ($pidStr -match '^\d+$' -and [int]$pidStr -gt 0 -and [int]$pidStr -ne $PID) {
        $proc = Get-Process -Id ([int]$pidStr) -ErrorAction SilentlyContinue
        if ($proc -and $proc.ProcessName -match "^(php|node|httpd|cmd|powershell)$") {
            Stop-Process -Id $proc.Id -Force -ErrorAction SilentlyContinue
            Write-Host "[OK] Menutup listener port $Port ($($proc.ProcessName), PID $($proc.Id))." -ForegroundColor Green
            $stoppedCount++
        }
    }
}

Start-Sleep -Milliseconds 600
$stillUp = $false
if (Get-Command Test-CbtTcpPort -ErrorAction SilentlyContinue) {
    $stillUp = Test-CbtTcpPort "127.0.0.1" $Port 600
}

Write-Host ""
if ($stillUp) {
    Write-Host "[PERINGATAN] Port $Port masih aktif oleh aplikasi lain. Tutup jendela terminal CBT secara manual jika masih terbuka." -ForegroundColor Yellow
} elseif ($stoppedCount -gt 0) {
    Write-Host "[SELESAI] Semua server CBT Sekolah berhasil dimatikan." -ForegroundColor Green
    Write-Host "Catatan: Database tetap dibiarkan aman (data soal & nilai tidak terhapus)." -ForegroundColor DarkGray
} else {
    Write-Host "[INFO] Tidak ada server CBT Sekolah yang sedang aktif." -ForegroundColor Yellow
}
Write-Host ""
