param(
    [int]$Port = 8765,
    [string]$HostName = "127.0.0.1"
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

$ProjectRoot = (Resolve-Path (Join-Path $PSScriptRoot "..")).Path
$PhpExe = "C:\xampp\php\php.exe"
$RouterScript = Join-Path $PSScriptRoot "owner_console_router.php"
$ServerLog = Join-Path $ProjectRoot "storage\logs\owner-console-server.log"
$ServerErrorLog = Join-Path $ProjectRoot "storage\logs\owner-console-server-error.log"
$LauncherErrorLog = Join-Path $ProjectRoot "storage\logs\owner-console-launcher-error.log"
$Url = "http://${HostName}:$Port/settings#system-backups"

trap {
    try {
        New-Item -ItemType Directory -Force -Path (Split-Path -Path $LauncherErrorLog -Parent) | Out-Null
        $timestamp = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
        "[$timestamp] $($_.Exception.Message)" | Add-Content -LiteralPath $LauncherErrorLog
    } catch {
        # Nothing else to do if logging itself fails.
    }

    throw
}

function Test-OwnerConsoleServer {
    param([string]$BaseUrl)

    try {
        $response = Invoke-WebRequest -Uri $BaseUrl -UseBasicParsing -TimeoutSec 2

        return $response.StatusCode -ge 200 -and $response.StatusCode -lt 500
    } catch {
        return $false
    }
}

if (-not (Test-Path -LiteralPath $PhpExe -PathType Leaf)) {
    throw "PHP executable not found: $PhpExe"
}

if (-not (Test-Path -LiteralPath $RouterScript -PathType Leaf)) {
    throw "Owner console router not found: $RouterScript"
}

if (-not (Test-OwnerConsoleServer "http://${HostName}:$Port/")) {
    New-Item -ItemType Directory -Force -Path (Split-Path -Path $ServerLog -Parent) | Out-Null

    Start-Process `
        -FilePath $PhpExe `
        -ArgumentList @("-S", "${HostName}:$Port", $RouterScript) `
        -WorkingDirectory $ProjectRoot `
        -WindowStyle Hidden `
        -RedirectStandardOutput $ServerLog `
        -RedirectStandardError $ServerErrorLog

    $deadline = (Get-Date).AddSeconds(10)

    while ((Get-Date) -lt $deadline) {
        if (Test-OwnerConsoleServer "http://${HostName}:$Port/") {
            break
        }

        Start-Sleep -Milliseconds 500
    }
}

$browserCandidates = @()

foreach ($root in @(${env:ProgramFiles(x86)}, $env:ProgramFiles, $env:LocalAppData)) {
    if ([string]::IsNullOrWhiteSpace($root)) {
        continue
    }

    $browserCandidates += Join-Path $root "Microsoft\Edge\Application\msedge.exe"
    $browserCandidates += Join-Path $root "Google\Chrome\Application\chrome.exe"
}

$browserPath = $browserCandidates | Where-Object { Test-Path -LiteralPath $_ -PathType Leaf } | Select-Object -First 1

if ([string]::IsNullOrWhiteSpace($browserPath)) {
    Start-Process $Url
    exit 0
}

Start-Process -FilePath $browserPath -ArgumentList @("--app=$Url", "--new-window")
