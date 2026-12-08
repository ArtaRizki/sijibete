# Shared PowerShell 5.1 helpers for CBT Sekolah Windows batch launchers

function Test-CbtTcpPort([string]$HostName, [int]$TargetPort, [int]$TimeoutMs = 800) {
    try {
        $client = New-Object System.Net.Sockets.TcpClient
        $iar = $client.BeginConnect($HostName, $TargetPort, $null, $null)
        $connected = $iar.AsyncWaitHandle.WaitOne($TimeoutMs, $false)
        if ($connected) {
            try { $client.EndConnect($iar); $client.Close(); return $true } catch {}
        }
        $client.Close()
    } catch {}
    return $false
}

function Resolve-CbtPhp83Dir {
    $dirs = @()

    if (Test-Path "C:\CBT-Tools\php83\php.exe") {
        $dirs += "C:\CBT-Tools\php83"
    }

    if (Test-Path "C:\laragon\bin\php") {
        $dirs += Get-ChildItem "C:\laragon\bin\php" -Directory -ErrorAction SilentlyContinue |
            Where-Object { $_.Name -match "php-8\.[3-9]" } |
            Sort-Object Name -Descending |
            Select-Object -ExpandProperty FullName
    }

    $wingetRoots = @((Join-Path $env:LOCALAPPDATA "Microsoft\WinGet\Packages"))
    if (Test-Path "C:\Users") {
        $wingetRoots += Get-ChildItem "C:\Users" -Directory -ErrorAction SilentlyContinue |
            ForEach-Object { Join-Path $_.FullName "AppData\Local\Microsoft\WinGet\Packages" }
    }
    foreach ($wr in ($wingetRoots | Select-Object -Unique)) {
        if (Test-Path $wr) {
            $dirs += Get-ChildItem $wr -Directory -Filter "PHP.PHP.8.*" -ErrorAction SilentlyContinue |
                Sort-Object Name -Descending |
                ForEach-Object {
                    $exe = Get-ChildItem $_.FullName -Recurse -Filter "php.exe" -ErrorAction SilentlyContinue | Select-Object -First 1
                    if ($exe) { $exe.DirectoryName }
                }
        }
    }

    foreach ($p in @("C:\Program Files\PHP", "C:\php", "C:\tools\php")) {
        if (Test-Path $p) {
            $exe = Get-ChildItem $p -Recurse -Filter "php.exe" -ErrorAction SilentlyContinue | Select-Object -First 1
            if ($exe) { $dirs += $exe.DirectoryName }
        }
    }

    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($cmd) {
        $realBin = (& $cmd.Source -r "echo PHP_BINARY;" 2>$null)
        if ($realBin -and (Test-Path $realBin)) { $dirs += (Split-Path -Parent $realBin) }
    }

    foreach ($d in ($dirs | Where-Object { $_ } | Select-Object -Unique)) {
        $exe = Join-Path $d "php.exe"
        if (Test-Path $exe) {
            $ver = (& $exe -r "echo PHP_VERSION_ID;" 2>$null)
            if ($ver -match '^\d+$' -and [int]$ver -ge 80300) { return $d }
        }
    }

    return $null
}

function Read-CbtEnvMap([string]$EnvPath) {
    $map = @{}
    if (-not (Test-Path $EnvPath)) {
        return $map
    }

    foreach ($rawLine in (Get-Content -Path $EnvPath -ErrorAction SilentlyContinue)) {
        $line = $rawLine.Trim()
        if ($line -eq "" -or $line.StartsWith("#")) { continue }
        $eqIdx = $line.IndexOf("=")
        if ($eqIdx -lt 1) { continue }
        $key = $line.Substring(0, $eqIdx).Trim()
        $val = $line.Substring($eqIdx + 1).Trim()
        if (($val.StartsWith('"') -and $val.EndsWith('"')) -or ($val.StartsWith("'") -and $val.EndsWith("'"))) {
            if ($val.Length -ge 2) {
                $val = $val.Substring(1, $val.Length - 2)
            }
        }
        $map[$key] = $val
    }
    return $map
}

function Find-CbtMysqlDumpExe {
    foreach ($cmdName in @("mariadb-dump", "mysqldump")) {
        $cmd = Get-Command $cmdName -ErrorAction SilentlyContinue
        if ($cmd) { return $cmd.Source }
    }

    $candidates = @(
        "C:\xampp\mysql\bin\mysqldump.exe",
        "C:\xampp\mysql\bin\mariadb-dump.exe"
    )

    if (Test-Path "C:\laragon\bin\mysql") {
        $candidates += Get-ChildItem "C:\laragon\bin\mysql" -Directory -ErrorAction SilentlyContinue |
            ForEach-Object {
                @(
                    (Join-Path $_.FullName "bin\mysqldump.exe"),
                    (Join-Path $_.FullName "bin\mariadb-dump.exe")
                )
            }
    }

    foreach ($base in @("C:\Program Files", "C:\Program Files (x86)")) {
        if (Test-Path $base) {
            $candidates += Get-ChildItem $base -Directory -Filter "MariaDB*" -ErrorAction SilentlyContinue |
                ForEach-Object {
                    @(
                        (Join-Path $_.FullName "bin\mariadb-dump.exe"),
                        (Join-Path $_.FullName "bin\mysqldump.exe")
                    )
                }
            $candidates += Get-ChildItem $base -Directory -Filter "MySQL*" -ErrorAction SilentlyContinue |
                ForEach-Object { Join-Path $_.FullName "MySQL Server*\bin\mysqldump.exe" } |
                ForEach-Object { Get-ChildItem $_ -ErrorAction SilentlyContinue | Select-Object -ExpandProperty FullName }
        }
    }

    foreach ($path in ($candidates | Where-Object { $_ } | Select-Object -Unique)) {
        if (Test-Path $path) { return $path }
    }

    return $null
}

function Invoke-CbtDownloadFile([string]$Url, [string]$OutFile) {
    [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
    $dir = Split-Path -Parent $OutFile
    if ($dir -and -not (Test-Path $dir)) {
        New-Item -ItemType Directory -Force -Path $dir | Out-Null
    }

    if (Get-Command curl.exe -ErrorAction SilentlyContinue) {
        foreach ($ipFlag in @("-4", "")) {
            $curlArgs = @("-fsSL", "--retry", "3", "--connect-timeout", "20", "-o", $OutFile, $Url)
            if ($ipFlag -ne "") { $curlArgs = @($ipFlag) + $curlArgs }
            $global:LASTEXITCODE = 0
            & curl.exe @curlArgs
            if ($LASTEXITCODE -eq 0 -and (Test-Path $OutFile) -and (Get-Item $OutFile).Length -gt 1024) {
                return
            }
        }
    }

    Invoke-WebRequest -Uri $Url -OutFile $OutFile -UseBasicParsing -ErrorAction Stop
}

