param(
    [string]$SourcePath = "C:\xampp\htdocs"
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

$StatusFolder = Join-Path $SourcePath "storage\backups\htdocs"
$RunLockPath = Join-Path $StatusFolder ".backup-run.lock"
$BackupScript = Join-Path $SourcePath "scripts\backup_htdocs_to_drive.ps1"

function ConvertTo-JsonResponse {
    param([object]$Data)

    $Data | ConvertTo-Json -Compress -Depth 6
}

function Test-BackupRunLock {
    param([string]$Path)

    try {
        New-Item -ItemType Directory -Force -Path (Split-Path -Path $Path -Parent) | Out-Null
        $stream = [System.IO.File]::Open(
            $Path,
            [System.IO.FileMode]::OpenOrCreate,
            [System.IO.FileAccess]::ReadWrite,
            [System.IO.FileShare]::None
        )
        $stream.Dispose()

        return $false
    } catch {
        return $true
    }
}

try {
    if (-not (Test-Path -LiteralPath $BackupScript -PathType Leaf)) {
        throw "Backup script not found: $BackupScript"
    }

    if (Test-BackupRunLock $RunLockPath) {
        throw "A backup is already running."
    }

    $powershellPath = Join-Path $env:SystemRoot "System32\WindowsPowerShell\v1.0\powershell.exe"

    if (-not (Test-Path -LiteralPath $powershellPath -PathType Leaf)) {
        $powershellPath = "powershell.exe"
    }

    $arguments = "-NoProfile -ExecutionPolicy Bypass -File `"$BackupScript`""
    $process = Start-Process `
        -FilePath $powershellPath `
        -ArgumentList $arguments `
        -WorkingDirectory $SourcePath `
        -WindowStyle Hidden `
        -PassThru

    ConvertTo-JsonResponse ([ordered]@{
        started = $true
        pid = $process.Id
        script = $BackupScript
    })
    exit 0
} catch {
    ConvertTo-JsonResponse ([ordered]@{
        started = $false
        error = $_.Exception.Message
    })
    exit 1
}
