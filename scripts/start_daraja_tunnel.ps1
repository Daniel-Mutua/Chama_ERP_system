$ErrorActionPreference = 'Stop'

$projectRoot = 'C:\xampp\htdocs'
$exe = 'C:\Program Files (x86)\cloudflared\cloudflared.exe'
$envPath = Join-Path $projectRoot '.env'
$logDir = Join-Path $projectRoot 'storage\logs'
$logPath = Join-Path $logDir 'cloudflared.log'
$pidPath = Join-Path $logDir 'cloudflared.pid'

if (-not (Test-Path $exe)) {
    throw "cloudflared.exe was not found at $exe"
}

New-Item -ItemType Directory -Force -Path $logDir | Out-Null

if (Test-Path $pidPath) {
    $existingPid = (Get-Content $pidPath -ErrorAction SilentlyContinue | Select-Object -First 1).Trim()

    if ($existingPid -match '^\d+$') {
        $existingProcess = Get-Process -Id ([int] $existingPid) -ErrorAction SilentlyContinue

        if ($null -ne $existingProcess) {
            Stop-Process -Id $existingProcess.Id -Force
            Start-Sleep -Seconds 1
        }
    }
}

if (Test-Path $logPath) {
    Remove-Item -LiteralPath $logPath -Force
}

$process = Start-Process -FilePath $exe `
    -ArgumentList @(
        'tunnel',
        '--url', 'http://localhost:80',
        '--no-autoupdate',
        '--logfile', $logPath,
        '--loglevel', 'info',
        '--metrics', 'localhost:20241'
    ) `
    -WindowStyle Hidden `
    -PassThru

Set-Content -Path $pidPath -Value $process.Id

$tunnelUrl = $null

for ($attempt = 0; $attempt -lt 30; $attempt++) {
    Start-Sleep -Seconds 1

    if (-not (Test-Path $logPath)) {
        continue
    }

    $match = Select-String -Path $logPath -Pattern 'https://[a-z0-9-]+\.trycloudflare\.com' -AllMatches -ErrorAction SilentlyContinue |
        Select-Object -First 1

    if ($null -ne $match) {
        $tunnelUrl = $match.Matches[0].Value
        break
    }
}

if ([string]::IsNullOrWhiteSpace($tunnelUrl)) {
    throw 'Unable to determine the Cloudflare Tunnel URL from the cloudflared log.'
}

$envLines = Get-Content $envPath
$updated = $false

for ($index = 0; $index -lt $envLines.Count; $index++) {
    if ($envLines[$index] -match '^DARAJA_CALLBACK_BASE_URL=') {
        $envLines[$index] = "DARAJA_CALLBACK_BASE_URL=$tunnelUrl"
        $updated = $true
        break
    }
}

if (-not $updated) {
    $envLines += "DARAJA_CALLBACK_BASE_URL=$tunnelUrl"
}

Set-Content -Path $envPath -Value $envLines

Write-Output "Tunnel URL: $tunnelUrl"
Write-Output 'Daraja callback base URL updated in .env'
Write-Output "Tunnel PID: $($process.Id)"
