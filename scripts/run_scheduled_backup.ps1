param(
    [string]$SourcePath = "C:\xampp\htdocs",
    [ValidateSet("hourly", "six_hours", "daily", "weekly")]
    [string]$TriggerFrequency = "daily"
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

$StatusFolder = Join-Path $SourcePath "storage\backups\htdocs"
$SchedulePath = Join-Path $StatusFolder "schedule.json"
$StatePath = Join-Path $StatusFolder "schedule-state.json"
$LatestStatusPath = Join-Path $StatusFolder "latest-status.json"
$BackupScript = Join-Path $SourcePath "scripts\backup_htdocs_to_drive.ps1"
$LogPath = "C:\xampp\backups\scheduled_backup_runner.log"

function Write-RunnerLog {
    param([string]$Message)

    $timestamp = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
    $line = "[$timestamp] $Message"
    Write-Host $line

    try {
        New-Item -ItemType Directory -Force -Path (Split-Path -Path $LogPath -Parent) | Out-Null
        Add-Content -LiteralPath $LogPath -Value $line
    } catch {
        Write-Host ("Unable to write scheduled backup runner log: " + $_.Exception.Message)
    }
}

function Read-JsonFile {
    param([string]$Path)

    if (-not (Test-Path -LiteralPath $Path -PathType Leaf)) {
        return $null
    }

    try {
        return (Get-Content -LiteralPath $Path -Raw | ConvertFrom-Json)
    } catch {
        Write-RunnerLog "Unable to read JSON file ${Path}: $($_.Exception.Message)"
        return $null
    }
}

function Write-JsonFile {
    param(
        [string]$Path,
        [object]$Data
    )

    New-Item -ItemType Directory -Force -Path (Split-Path -Path $Path -Parent) | Out-Null
    $Data | ConvertTo-Json -Depth 8 | Set-Content -LiteralPath $Path -Encoding UTF8
}

function ConvertTo-DateTimeOrNull {
    param([object]$Value)

    $text = [string]$Value

    if ([string]::IsNullOrWhiteSpace($text)) {
        return $null
    }

    try {
        return [datetime]::Parse($text)
    } catch {
        return $null
    }
}

function Get-LatestBackupTime {
    $candidates = @()
    $state = Read-JsonFile $StatePath
    $latestStatus = Read-JsonFile $LatestStatusPath

    if ($null -ne $state) {
        $completedAt = ConvertTo-DateTimeOrNull $state.last_completed_at

        if ($null -ne $completedAt) {
            $candidates += $completedAt
        }
    }

    if ($null -ne $latestStatus -and [string]$latestStatus.state -eq "success") {
        $updatedAt = ConvertTo-DateTimeOrNull $latestStatus.updated_at

        if ($null -ne $updatedAt) {
            $candidates += $updatedAt
        }
    }

    if ($candidates.Count -eq 0) {
        return $null
    }

    return ($candidates | Sort-Object -Descending | Select-Object -First 1)
}

function Get-LatestDueSlot {
    param(
        [string]$Frequency,
        [datetime]$Now
    )

    switch ($Frequency) {
        "hourly" {
            return [datetime]::new($Now.Year, $Now.Month, $Now.Day, $Now.Hour, 0, 0)
        }
        "six_hours" {
            $slotHour = $Now.Hour - ($Now.Hour % 6)
            return [datetime]::new($Now.Year, $Now.Month, $Now.Day, $slotHour, 0, 0)
        }
        "daily" {
            $slot = $Now.Date.AddHours(2)
            if ($Now -lt $slot) {
                $slot = $slot.AddDays(-1)
            }

            return $slot
        }
        "weekly" {
            $daysSinceSunday = [int]$Now.DayOfWeek
            $slot = $Now.Date.AddDays(-1 * $daysSinceSunday).AddHours(2)

            if ($Now -lt $slot) {
                $slot = $slot.AddDays(-7)
            }

            return $slot
        }
        default {
            return $null
        }
    }
}

$now = Get-Date
$schedule = Read-JsonFile $SchedulePath
$frequency = if ($null -ne $schedule -and -not [string]::IsNullOrWhiteSpace([string]$schedule.frequency)) {
    [string]$schedule.frequency
} else {
    "daily"
}

if ($frequency -eq "disabled") {
    Write-RunnerLog "Automatic backups are disabled. No backup started."
    $existingState = Read-JsonFile $StatePath
    $lastCompletedAt = if ($null -ne $existingState) { $existingState.last_completed_at } else { $null }

    Write-JsonFile $StatePath ([ordered]@{
        frequency = $frequency
        last_checked_at = $now.ToString("yyyy-MM-dd HH:mm:ss")
        last_due_slot = $null
        last_completed_at = $lastCompletedAt
        last_result = "disabled"
    })
    exit 0
}

if ($frequency -ne $TriggerFrequency) {
    Write-RunnerLog "Skipped strict trigger. Selected frequency=$frequency, trigger frequency=$TriggerFrequency."
    $existingState = Read-JsonFile $StatePath
    $lastCompletedAt = if ($null -ne $existingState) { $existingState.last_completed_at } else { $null }

    Write-JsonFile $StatePath ([ordered]@{
        frequency = $frequency
        trigger_frequency = $TriggerFrequency
        last_checked_at = $now.ToString("yyyy-MM-dd HH:mm:ss")
        last_due_slot = $null
        last_completed_at = $lastCompletedAt
        last_result = "skipped_frequency_mismatch"
    })
    exit 0
}

$dueSlot = Get-LatestDueSlot $TriggerFrequency $now

if ($null -eq $dueSlot) {
    Write-RunnerLog "Unknown backup frequency '$frequency'. No backup started."
    exit 1
}

$latestBackupTime = Get-LatestBackupTime
$isDue = $null -eq $latestBackupTime -or $latestBackupTime -lt $dueSlot

if (-not $isDue) {
    Write-RunnerLog "No backup due. Frequency=$frequency, trigger=$TriggerFrequency, latest due slot=$($dueSlot.ToString("yyyy-MM-dd HH:mm:ss")), latest backup=$($latestBackupTime.ToString("yyyy-MM-dd HH:mm:ss"))."
    Write-JsonFile $StatePath ([ordered]@{
        frequency = $frequency
        trigger_frequency = $TriggerFrequency
        last_checked_at = $now.ToString("yyyy-MM-dd HH:mm:ss")
        last_due_slot = $dueSlot.ToString("yyyy-MM-dd HH:mm:ss")
        last_completed_at = $latestBackupTime.ToString("yyyy-MM-dd HH:mm:ss")
        last_result = "not_due"
    })
    exit 0
}

if (-not (Test-Path -LiteralPath $BackupScript -PathType Leaf)) {
    Write-RunnerLog "Backup script not found: $BackupScript"
    exit 1
}

Write-RunnerLog "Starting scheduled backup. Frequency=$frequency, trigger=$TriggerFrequency, due slot=$($dueSlot.ToString("yyyy-MM-dd HH:mm:ss"))."
$backupOutput = & powershell.exe -NoProfile -ExecutionPolicy Bypass -File $BackupScript 2>&1
$backupExitCode = $LASTEXITCODE

foreach ($line in $backupOutput) {
    Write-RunnerLog ([string]$line)
}

$finishedAt = Get-Date

if ($backupExitCode -eq 0) {
    Write-JsonFile $StatePath ([ordered]@{
        frequency = $frequency
        trigger_frequency = $TriggerFrequency
        last_checked_at = $finishedAt.ToString("yyyy-MM-dd HH:mm:ss")
        last_due_slot = $dueSlot.ToString("yyyy-MM-dd HH:mm:ss")
        last_started_at = $now.ToString("yyyy-MM-dd HH:mm:ss")
        last_completed_at = $finishedAt.ToString("yyyy-MM-dd HH:mm:ss")
        last_result = "success"
        exit_code = $backupExitCode
    })
    Write-RunnerLog "Scheduled backup completed successfully."
    exit 0
}

Write-JsonFile $StatePath ([ordered]@{
    frequency = $frequency
    trigger_frequency = $TriggerFrequency
    last_checked_at = $finishedAt.ToString("yyyy-MM-dd HH:mm:ss")
    last_due_slot = $dueSlot.ToString("yyyy-MM-dd HH:mm:ss")
    last_started_at = $now.ToString("yyyy-MM-dd HH:mm:ss")
    last_completed_at = $null
    last_result = "failed"
    exit_code = $backupExitCode
})
Write-RunnerLog "Scheduled backup failed with exit code $backupExitCode."
exit $backupExitCode
