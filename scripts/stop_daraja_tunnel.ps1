$ErrorActionPreference = 'Stop'

$pidPath = 'C:\xampp\htdocs\storage\logs\cloudflared.pid'

if (-not (Test-Path $pidPath)) {
    Write-Output 'No tunnel PID file found.'
    exit 0
}

$pidValue = (Get-Content $pidPath -ErrorAction SilentlyContinue | Select-Object -First 1).Trim()

if ($pidValue -match '^\d+$') {
    $process = Get-Process -Id ([int] $pidValue) -ErrorAction SilentlyContinue

    if ($null -ne $process) {
        Stop-Process -Id $process.Id -Force
        Write-Output "Stopped tunnel process $pidValue."
    } else {
        Write-Output "Tunnel process $pidValue was not running."
    }
} else {
    Write-Output 'Tunnel PID file did not contain a valid process id.'
}

Remove-Item -LiteralPath $pidPath -Force -ErrorAction SilentlyContinue
