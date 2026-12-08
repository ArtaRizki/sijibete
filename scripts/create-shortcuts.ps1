param(
    [switch]$Silent
)

$ErrorActionPreference = "Stop"
$RootDir = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
$DesktopDir = [Environment]::GetFolderPath("Desktop")

if (-not $DesktopDir -or -not (Test-Path $DesktopDir)) {
    if (-not $Silent) {
        Write-Host "[ERROR] Folder Desktop Windows tidak ditemukan." -ForegroundColor Red
    }
    exit 1
}

$shell = New-Object -ComObject WScript.Shell

$shortcuts = @(
    @{
        Name = "Jalankan CBT Sekolah.lnk"
        Target = Join-Path $RootDir "START_CBT.bat"
        Desc = "Nyalakan server lokal & buka panel CBT Sekolah"
        Icon = "$env:SystemRoot\System32\SHELL32.dll,137"
    },
    @{
        Name = "Matikan CBT Sekolah.lnk"
        Target = Join-Path $RootDir "STOP_CBT.bat"
        Desc = "Matikan server CBT Sekolah dengan aman"
        Icon = "$env:SystemRoot\System32\SHELL32.dll,27"
    },
    @{
        Name = "Cek IP CBT Sekolah.lnk"
        Target = Join-Path $RootDir "CEK_IP_CBT.bat"
        Desc = "Lihat alamat IP LAN untuk HP murid"
        Icon = "$env:SystemRoot\System32\SHELL32.dll,14"
    },
    @{
        Name = "Backup Data CBT Sekolah.lnk"
        Target = Join-Path $RootDir "BACKUP_DATA.bat"
        Desc = "Cadangkan database soal, nilai, dan gambar"
        Icon = "$env:SystemRoot\System32\SHELL32.dll,6"
    }
)

if (-not $Silent) {
    Write-Host "=====================================================" -ForegroundColor Cyan
    Write-Host "     CBT SEKOLAH - BUAT SHORTCUT DI DESKTOP          " -ForegroundColor Cyan
    Write-Host "=====================================================" -ForegroundColor Cyan
    Write-Host ""
}

foreach ($item in $shortcuts) {
    if (-not (Test-Path $item.Target)) { continue }
    $lnkPath = Join-Path $DesktopDir $item.Name
    $shortcut = $shell.CreateShortcut($lnkPath)
    $shortcut.TargetPath = $item.Target
    $shortcut.WorkingDirectory = $RootDir
    $shortcut.Description = $item.Desc
    $shortcut.IconLocation = $item.Icon
    $shortcut.Save()
    if (-not $Silent) {
        Write-Host "[OK] Shortcut dibuat: $($item.Name)" -ForegroundColor Green
    }
}

if (-not $Silent) {
    Write-Host ""
    Write-Host "Semua ikon pintasan sudah tampil di Desktop Anda ($DesktopDir)." -ForegroundColor Cyan
    Write-Host ""
}
