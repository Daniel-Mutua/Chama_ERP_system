param(
    [ValidateSet("disabled", "hourly", "six_hours", "daily", "weekly")]
    [string]$Frequency = "daily",
    [switch]$StatusOnly,
    [switch]$InstallAll,
    [string]$TaskNamePrefix = "Chama Htdocs Cloud Backup",
    [string]$SourcePath = "C:\xampp\htdocs"
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

function ConvertTo-JsonResponse {
    param([object]$Data)

    $Data | ConvertTo-Json -Compress -Depth 10
}

function Get-CsvField {
    param(
        [object]$Row,
        [string[]]$Names
    )

    foreach ($name in $Names) {
        if ($Row.PSObject.Properties.Name -contains $name) {
            return [string]$Row.$name
        }
    }

    return $null
}

function Get-TaskDefinitions {
    param(
        [string]$Prefix,
        [string]$RunnerScript,
        [string]$PowershellPath
    )

    return [ordered]@{
        hourly = [ordered]@{
            task_name = "$Prefix - Hourly"
            frequency = "hourly"
            label = "Every hour"
            trigger_args = @("/SC", "HOURLY", "/MO", "1", "/ST", "00:00")
            runner_args = "-NoProfile -ExecutionPolicy Bypass -File `"$RunnerScript`" -TriggerFrequency hourly"
        }
        six_hours = [ordered]@{
            task_name = "$Prefix - Every 6 Hours"
            frequency = "six_hours"
            label = "Every 6 hours"
            trigger_args = @("/SC", "HOURLY", "/MO", "6", "/ST", "00:00")
            runner_args = "-NoProfile -ExecutionPolicy Bypass -File `"$RunnerScript`" -TriggerFrequency six_hours"
        }
        daily = [ordered]@{
            task_name = "$Prefix - Daily"
            frequency = "daily"
            label = "Daily at 2:00 AM"
            trigger_args = @("/SC", "DAILY", "/ST", "02:00")
            runner_args = "-NoProfile -ExecutionPolicy Bypass -File `"$RunnerScript`" -TriggerFrequency daily"
        }
        weekly = [ordered]@{
            task_name = "$Prefix - Weekly"
            frequency = "weekly"
            label = "Weekly Sunday at 2:00 AM"
            trigger_args = @("/SC", "WEEKLY", "/D", "SUN", "/ST", "02:00")
            runner_args = "-NoProfile -ExecutionPolicy Bypass -File `"$RunnerScript`" -TriggerFrequency weekly"
        }
    }
}

function Invoke-ScheduledTaskCommand {
    param([string[]]$Arguments)

    $previousPreference = $ErrorActionPreference
    $ErrorActionPreference = "Continue"

    try {
        $output = & schtasks.exe @Arguments 2>&1
        $exitCode = $LASTEXITCODE
    } finally {
        $ErrorActionPreference = $previousPreference
    }

    return [ordered]@{
        exit_code = $exitCode
        output = ($output -join "`n")
    }
}

function Get-BackupTaskStatus {
    param([string]$Name)

    $result = Invoke-ScheduledTaskCommand @("/Query", "/TN", $Name, "/FO", "CSV", "/V")

    if ($result.exit_code -ne 0) {
        return [ordered]@{
            exists = $false
            task_name = $Name
            status = "not_installed"
            next_run_time = $null
            last_run_time = $null
            last_result = $null
            task_to_run = $null
            raw = $result.output
        }
    }

    $rows = @($result.output | ConvertFrom-Csv)
    $row = if ($rows.Count -gt 0) { $rows[0] } else { $null }

    return [ordered]@{
        exists = $true
        task_name = $Name
        status = if ($null -ne $row) { Get-CsvField $row @("Status") } else { "installed" }
        next_run_time = if ($null -ne $row) { Get-CsvField $row @("Next Run Time") } else { $null }
        last_run_time = if ($null -ne $row) { Get-CsvField $row @("Last Run Time") } else { $null }
        last_result = if ($null -ne $row) { Get-CsvField $row @("Last Result") } else { $null }
        task_to_run = if ($null -ne $row) { Get-CsvField $row @("Task To Run") } else { $null }
        raw = $null
    }
}

function Install-BackupTask {
    param(
        [object]$Definition,
        [string]$PowershellPath
    )

    $taskCommand = "`"$PowershellPath`" " + $Definition.runner_args
    $createArgs = @("/Create", "/TN", $Definition.task_name, "/TR", $taskCommand, "/F") + $Definition.trigger_args
    $result = Invoke-ScheduledTaskCommand $createArgs

    if ($result.exit_code -ne 0) {
        throw "Unable to create scheduled backup task '$($Definition.task_name)': $($result.output)"
    }

    return [ordered]@{
        frequency = $Definition.frequency
        task_name = $Definition.task_name
        command = $taskCommand
        output = $result.output
        task = Get-BackupTaskStatus $Definition.task_name
    }
}

function Remove-LegacyTask {
    param([string]$Name)

    $existing = Get-BackupTaskStatus $Name

    if (-not $existing.exists) {
        return $null
    }

    $result = Invoke-ScheduledTaskCommand @("/Delete", "/TN", $Name, "/F")

    return [ordered]@{
        task_name = $Name
        deleted = $result.exit_code -eq 0
        output = $result.output
    }
}

try {
    $runnerScript = Join-Path $SourcePath "scripts\run_scheduled_backup.ps1"

    if (-not (Test-Path -LiteralPath $runnerScript -PathType Leaf)) {
        throw "Scheduled backup runner script not found: $runnerScript"
    }

    $powershellPath = Join-Path $env:SystemRoot "System32\WindowsPowerShell\v1.0\powershell.exe"

    if (-not (Test-Path -LiteralPath $powershellPath -PathType Leaf)) {
        $powershellPath = "powershell.exe"
    }

    $definitions = Get-TaskDefinitions $TaskNamePrefix $runnerScript $powershellPath

    if ($StatusOnly) {
        if ($Frequency -eq "disabled") {
            ConvertTo-JsonResponse ([ordered]@{
                exists = $false
                task_name = $TaskNamePrefix
                status = "manual_only"
                next_run_time = $null
                last_run_time = $null
                last_result = $null
                task_to_run = $null
                raw = $null
                tasks = @($definitions.Keys | ForEach-Object { Get-BackupTaskStatus $definitions[$_].task_name })
            })
            exit 0
        }

        ConvertTo-JsonResponse (Get-BackupTaskStatus $definitions[$Frequency].task_name)
        exit 0
    }

    if ($InstallAll -or $Frequency -eq "disabled") {
        $installed = @()

        if ($Frequency -ne "disabled") {
            foreach ($key in $definitions.Keys) {
                $installed += Install-BackupTask $definitions[$key] $powershellPath
            }
        }

        $legacy = Remove-LegacyTask $TaskNamePrefix

        ConvertTo-JsonResponse ([ordered]@{
            mode = if ($Frequency -eq "disabled") { "manual_only" } else { "strict_task_set" }
            task_name_prefix = $TaskNamePrefix
            installed = $installed
            legacy = $legacy
            selected_task = if ($Frequency -ne "disabled") { Get-BackupTaskStatus $definitions[$Frequency].task_name } else { $null }
        })
        exit 0
    }

    ConvertTo-JsonResponse (Install-BackupTask $definitions[$Frequency] $powershellPath)
    exit 0
} catch {
    ConvertTo-JsonResponse ([ordered]@{
        frequency = $Frequency
        task_name_prefix = $TaskNamePrefix
        error = $_.Exception.Message
    })
    exit 1
}
