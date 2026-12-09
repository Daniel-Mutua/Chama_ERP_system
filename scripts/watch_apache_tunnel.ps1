$ErrorActionPreference = 'Stop'

$projectRoot = 'C:\xampp\htdocs'
$logDir = Join-Path $projectRoot 'storage\logs'
$watcherLogPath = Join-Path $logDir 'apache-tunnel-watcher.log'
$watcherPidPath = Join-Path $logDir 'apache-tunnel-watcher.pid'
$tunnelPidPath = Join-Path $logDir 'cloudflared.pid'
$startScript = Join-Path $projectRoot 'scripts\start_daraja_tunnel.ps1'
$stopScript = Join-Path $projectRoot 'scripts\stop_daraja_tunnel.ps1'
$pollSeconds = 5

New-Item -ItemType Directory -Force -Path $logDir | Out-Null

function Write-Log {
    param([string] $Message)

    $timestamp = Get-Date -Format 'yyyy-MM-dd HH:mm:ss'
    Add-Content -Path $watcherLogPath -Value "[$timestamp] $Message"
}

function Get-ExistingWatcherProcess {
    if (-not (Test-Path $watcherPidPath)) {
        return $null
    }

    $existingPid = (Get-Content $watcherPidPath -ErrorAction SilentlyContinue | Select-Object -First 1).Trim()

    if (-not ($existingPid -match '^\d+$')) {
        return $null
    }

    if ([int] $existingPid -eq $PID) {
        return $null
    }

    return Get-Process -Id ([int] $existingPid) -ErrorAction SilentlyContinue
}

function Test-ApacheRunning {
    return @(Get-Process -Name 'httpd' -ErrorAction SilentlyContinue).Count -gt 0
}

function Get-TunnelProcess {
    if (-not (Test-Path $tunnelPidPath)) {
        return $null
    }

    $existingPid = (Get-Content $tunnelPidPath -ErrorAction SilentlyContinue | Select-Object -First 1).Trim()

    if (-not ($existingPid -match '^\d+$')) {
        return $null
    }

    $process = Get-Process -Id ([int] $existingPid) -ErrorAction SilentlyContinue

    if ($null -eq $process -or $process.ProcessName -notlike 'cloudflared*') {
        return $null
    }

    return $process
}

$existingWatcher = Get-ExistingWatcherProcess

if ($null -ne $existingWatcher) {
    Write-Log "Watcher already running under PID $($existingWatcher.Id). Exiting duplicate startup."
    exit 0
}

Set-Content -Path $watcherPidPath -Value $PID
Write-Log "Watcher started under PID $PID."

try {
    $lastApacheState = $null

    while ($true) {
        try {
            $apacheRunning = Test-ApacheRunning
            $tunnelProcess = Get-TunnelProcess
            $tunnelRunning = $null -ne $tunnelProcess

            if ($apacheRunning -and -not $tunnelRunning) {
                Write-Log 'Apache detected without an active tunnel. Starting Daraja tunnel.'
                powershell.exe -NoProfile -ExecutionPolicy Bypass -File $startScript | Out-Null
                Start-Sleep -Seconds 2
            } elseif (-not $apacheRunning -and $tunnelRunning) {
                Write-Log "Apache is stopped while tunnel PID $($tunnelProcess.Id) is still active. Stopping Daraja tunnel."
                powershell.exe -NoProfile -ExecutionPolicy Bypass -File $stopScript | Out-Null
                Start-Sleep -Seconds 2
            }

            if ($lastApacheState -ne $apacheRunning) {
                Write-Log ('Apache state changed to: ' + ($(if ($apacheRunning) { 'running' } else { 'stopped' })))
                $lastApacheState = $apacheRunning
            }
        } catch {
            Write-Log ('Watcher error: ' + $_.Exception.Message)
        }

        Start-Sleep -Seconds $pollSeconds
    }
} finally {
    Remove-Item -LiteralPath $watcherPidPath -Force -ErrorAction SilentlyContinue
    Write-Log "Watcher stopping under PID $PID."
}
