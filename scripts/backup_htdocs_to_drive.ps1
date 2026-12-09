param(
    [string]$SourcePath = "C:\xampp\htdocs",
    [Alias("DriveBackupFolder")]
    [string[]]$DriveBackupFolders = @(
        "G:\My Drive\Chama Backups",
        "H:\My Drive\Chama Backups",
        "I:\My Drive\Chama Backups",
        "J:\My Drive\Chama Backups",
        "C:\Users\james\OneDrive\Chama Backups"
    ),
    [string]$TempBackupFolder = "C:\xampp\backups",
    [int]$CloudCopyRetries = 5,
    [int]$CloudCopyRetryDelaySeconds = 5,
    [switch]$SkipDatedCopy,
    [switch]$KeepDatedCopy
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

$RunStartedAt = Get-Date
$RunId = $RunStartedAt.ToString("yyyyMMddHHmmss")
$ZipName = "Chama.zip"
$DatedZipName = "Chama-" + $RunStartedAt.ToString("yyyy-MM-dd-HHmmss") + ".zip"
$TempZip = Join-Path $TempBackupFolder $ZipName
$LogPath = Join-Path $TempBackupFolder "backup_htdocs_to_drive.log"
$PhpExe = "C:\xampp\php\php.exe"
$DatabaseBackupScript = Join-Path $SourcePath "scripts\backup_database.php"
$DatabaseBackupDir = Join-Path $SourcePath "storage\backups\database"
$DatabaseSql = Join-Path $DatabaseBackupDir "latest-cli.sql"
$DatabaseJson = Join-Path $DatabaseBackupDir "latest-cli.json"
$StatusFolder = Join-Path $SourcePath "storage\backups\htdocs"
$StatusPath = Join-Path $StatusFolder "latest-status.json"
$HistoryPath = Join-Path $StatusFolder "history.jsonl"
$RunLockPath = Join-Path $StatusFolder ".backup-run.lock"
$copyResults = @()
$runLockStream = $null

$KnownBackupAccounts = @{
    "G:" = [ordered]@{
        provider = "Google Drive"
        account_email = "jimmysystems8@gmail.com"
        account_label = "jimmysystems8@gmail.com"
    }
    "H:" = [ordered]@{
        provider = "Google Drive"
        account_email = "jamesmugukariuki@gmail.com"
        account_label = "jamesmugukariuki@gmail.com"
    }
    "I:" = [ordered]@{
        provider = "Google Drive"
        account_email = "jameskariuki274008@gmail.com"
        account_label = "jameskariuki274008@gmail.com"
    }
    "J:" = [ordered]@{
        provider = "Google Drive"
        account_email = "evoter01@gmail.com"
        account_label = "evoter01@gmail.com"
    }
}

function Write-Log {
    param([string]$Message)

    $timestamp = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
    $line = "[$timestamp] $Message"
    Write-Host $line

    # A backup must not fail merely because an editor, antivirus scan, or
    # status viewer briefly holds the rolling log open. The backup-run lock
    # still prevents two backup jobs from writing concurrently.
    $lastError = $null

    for ($attempt = 1; $attempt -le 5; $attempt++) {
        $stream = $null
        $writer = $null

        try {
            New-Item -ItemType Directory -Force -Path (Split-Path -Path $LogPath -Parent) | Out-Null
            $stream = [System.IO.File]::Open(
                $LogPath,
                [System.IO.FileMode]::OpenOrCreate,
                [System.IO.FileAccess]::Write,
                [System.IO.FileShare]::ReadWrite
            )
            $stream.Seek(0, [System.IO.SeekOrigin]::End) | Out-Null
            $writer = [System.IO.StreamWriter]::new($stream, [System.Text.UTF8Encoding]::new($false), 1024, $true)
            $writer.WriteLine($line)
            $writer.Flush()

            return
        } catch {
            $lastError = $_.Exception.Message

            if ($attempt -lt 5) {
                Start-Sleep -Milliseconds (200 * $attempt)
            }
        } finally {
            if ($null -ne $writer) {
                $writer.Dispose()
            }

            if ($null -ne $stream) {
                $stream.Dispose()
            }
        }
    }

    Write-Host ("Unable to write backup log after retries: " + $lastError)
}

function Write-BackupStatus {
    param(
        [string]$State,
        [string]$Step,
        [int]$Progress,
        [string]$Message,
        [object[]]$Destinations = @(),
        [string]$ErrorMessage = $null
    )

    try {
        New-Item -ItemType Directory -Force -Path $StatusFolder | Out-Null

        $status = [ordered]@{
            run_id = $RunId
            state = $State
            step = $Step
            progress = [Math]::Max(0, [Math]::Min(100, $Progress))
            message = $Message
            started_at = $RunStartedAt.ToString("yyyy-MM-dd HH:mm:ss")
            updated_at = (Get-Date).ToString("yyyy-MM-dd HH:mm:ss")
            source_path = $SourcePath
            temp_zip = $TempZip
            log_path = $LogPath
            rolling_zip_name = $ZipName
            dated_zip_name = if ($SkipDatedCopy) { $null } else { $DatedZipName }
            database_sql = $DatabaseSql
            database_metadata = $DatabaseJson
            destinations = @($Destinations)
            error = $ErrorMessage
        }

        $status | ConvertTo-Json -Depth 6 | Set-Content -LiteralPath $StatusPath -Encoding UTF8
    } catch {
        Write-Host ("Unable to write backup status: " + $_.Exception.Message)
    }
}

function Add-BackupHistory {
    param([hashtable]$Record)

    try {
        New-Item -ItemType Directory -Force -Path $StatusFolder | Out-Null
        ($Record | ConvertTo-Json -Compress -Depth 6) | Add-Content -LiteralPath $HistoryPath -Encoding UTF8
    } catch {
        Write-Host ("Unable to write backup history: " + $_.Exception.Message)
    }
}

function Get-DriveStorageStats {
    param([string]$Path)

    try {
        $qualifier = Split-Path -Path $Path -Qualifier

        if ([string]::IsNullOrWhiteSpace($qualifier)) {
            return [ordered]@{
                available = $false
                drive = $null
                total_bytes = $null
                used_bytes = $null
                free_bytes = $null
                used_percent = $null
                error = "Unable to determine the drive letter."
            }
        }

        $driveRoot = $qualifier + "\"
        $drive = [System.IO.DriveInfo]::new($driveRoot)
        $totalBytes = [int64]$drive.TotalSize
        $freeBytes = [int64]$drive.AvailableFreeSpace

        if ($totalBytes -le 0) {
            return [ordered]@{
                available = $false
                drive = $driveRoot
                total_bytes = $null
                used_bytes = $null
                free_bytes = $null
                used_percent = $null
                error = "Storage capacity is not visible to this process right now."
            }
        }

        $usedBytes = [int64]($totalBytes - $freeBytes)

        if ($usedBytes -lt 0) {
            $usedBytes = 0
        }

        $usedPercent = if ($totalBytes -gt 0) { [Math]::Round(($usedBytes / $totalBytes) * 100, 1) } else { $null }

        return [ordered]@{
            available = $true
            drive = $driveRoot
            total_bytes = $totalBytes
            used_bytes = $usedBytes
            free_bytes = $freeBytes
            used_percent = $usedPercent
            error = $null
        }
    } catch {
        return [ordered]@{
            available = $false
            drive = $null
            total_bytes = $null
            used_bytes = $null
            free_bytes = $null
            used_percent = $null
            error = $_.Exception.Message
        }
    }
}

function Get-OneDrivePersonalEmail {
    try {
        $account = Get-ItemProperty -Path "HKCU:\Software\Microsoft\OneDrive\Accounts\Personal" -ErrorAction Stop
        $email = [string]$account.UserEmail

        if (-not [string]::IsNullOrWhiteSpace($email)) {
            return $email.Trim()
        }
    } catch {
        return $null
    }

    return $null
}

function Get-BackupDestinationIdentity {
    param([string]$Path)

    $qualifier = Split-Path -Path $Path -Qualifier

    if (-not [string]::IsNullOrWhiteSpace($qualifier)) {
        $driveKey = $qualifier.ToUpperInvariant()

        if ($KnownBackupAccounts.ContainsKey($driveKey)) {
            return $KnownBackupAccounts[$driveKey]
        }
    }

    $normalizedPath = $Path.TrimEnd("\", "/")
    $oneDriveConsumer = [string]$env:OneDriveConsumer

    if ([string]::IsNullOrWhiteSpace($oneDriveConsumer)) {
        $oneDriveConsumer = "C:\Users\james\OneDrive"
    }

    if ($normalizedPath.StartsWith($oneDriveConsumer.TrimEnd("\", "/"), [System.StringComparison]::OrdinalIgnoreCase)) {
        $email = Get-OneDrivePersonalEmail

        return [ordered]@{
            provider = "OneDrive Personal"
            account_email = if ([string]::IsNullOrWhiteSpace($email)) { "jamesmugu274009@outlook.com" } else { $email }
            account_label = "OneDrive Personal"
        }
    }

    return [ordered]@{
        provider = "Cloud Drive"
        account_email = $null
        account_label = $qualifier
    }
}

function Enter-BackupRunLock {
    param([string]$Path)

    try {
        return [System.IO.File]::Open(
            $Path,
            [System.IO.FileMode]::OpenOrCreate,
            [System.IO.FileAccess]::ReadWrite,
            [System.IO.FileShare]::None
        )
    } catch {
        throw "Another htdocs backup is already running."
    }
}

function Exit-BackupRunLock {
    param([object]$LockStream)

    if ($null -ne $LockStream) {
        try {
            $LockStream.Dispose()
        } catch {
            # Ignore lock cleanup failures.
        }
    }
}

function Invoke-CloudDriveOperation {
    param(
        [scriptblock]$Operation,
        [string]$Description,
        [int]$Retries = $CloudCopyRetries,
        [int]$DelaySeconds = $CloudCopyRetryDelaySeconds
    )

    $attempt = 0
    $lastError = $null

    while ($attempt -lt [Math]::Max(1, $Retries)) {
        $attempt++

        try {
            return & $Operation
        } catch {
            $lastError = $_.Exception.Message

            if ($attempt -ge [Math]::Max(1, $Retries)) {
                break
            }

            Write-Log "$Description failed on attempt $attempt/${Retries}: $lastError. Retrying in $DelaySeconds seconds."
            Start-Sleep -Seconds $DelaySeconds
        }
    }

    throw "$Description failed after $([Math]::Max(1, $Retries)) attempt(s): $lastError"
}

function Ensure-BackupDestinationFolder {
    param([string]$Path)

    if (Test-Path -LiteralPath $Path -PathType Container) {
        return
    }

    New-Item -ItemType Directory -Force -Path $Path | Out-Null
}

function Test-BackupZipExclusion {
    param([string]$RelativePath)

    $normalized = $RelativePath.Replace("/", "\")

    return $normalized -like "storage\logs\*" `
        -or $normalized -like "storage\cache\*" `
        -or $normalized -like "storage\owner-console-webview\*" `
        -or $normalized -like "storage\backups\htdocs\*" `
        -or $normalized -like "storage\backups\database\.backup.lock" `
        -or $normalized -like "storage\backups\htdocs\*.lock" `
        -or $normalized -like "owner-console\packages\*" `
        -or $normalized -like ".codex-temp\*"
}

function New-BackupZip {
    param(
        [string]$Source,
        [string]$Destination
    )

    $sourceRoot = [System.IO.Path]::GetFullPath($Source).TrimEnd(
        [System.IO.Path]::DirectorySeparatorChar,
        [System.IO.Path]::AltDirectorySeparatorChar
    ) + [System.IO.Path]::DirectorySeparatorChar
    $zipStream = [System.IO.File]::Open($Destination, [System.IO.FileMode]::CreateNew)
    $archive = [System.IO.Compression.ZipArchive]::new($zipStream, [System.IO.Compression.ZipArchiveMode]::Create)
    $skippedFiles = @()

    try {
        Get-ChildItem -LiteralPath $Source -Recurse -File -Force | ForEach-Object {
            $fullPath = [System.IO.Path]::GetFullPath($_.FullName)
            $relativePath = $fullPath.Substring($sourceRoot.Length).Replace("\", "/")

            if (Test-BackupZipExclusion $relativePath) {
                $skippedFiles += $relativePath
                return
            }

            try {
                [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
                    $archive,
                    $fullPath,
                    $relativePath,
                    [System.IO.Compression.CompressionLevel]::Optimal
                ) | Out-Null
            } catch {
                throw "Unable to add $relativePath to backup zip: $($_.Exception.Message)"
            }
        }
    } finally {
        $archive.Dispose()
        $zipStream.Dispose()
    }

    return $skippedFiles
}

try {
    $DriveBackupFolders = @(
        $DriveBackupFolders |
            Where-Object { -not [string]::IsNullOrWhiteSpace($_) } |
            ForEach-Object { $_.Trim() } |
            Select-Object -Unique
    )

    if ($DriveBackupFolders.Count -eq 0) {
        throw "At least one cloud backup folder must be configured."
    }

    New-Item -ItemType Directory -Force -Path $TempBackupFolder | Out-Null
    New-Item -ItemType Directory -Force -Path $DatabaseBackupDir | Out-Null
    New-Item -ItemType Directory -Force -Path $StatusFolder | Out-Null
    $runLockStream = Enter-BackupRunLock $RunLockPath

    if (-not (Test-Path -LiteralPath $SourcePath -PathType Container)) {
        throw "Source folder not found: $SourcePath"
    }

    if (-not (Test-Path -LiteralPath $PhpExe -PathType Leaf)) {
        throw "PHP executable not found: $PhpExe"
    }

    if (-not (Test-Path -LiteralPath $DatabaseBackupScript -PathType Leaf)) {
        throw "Database backup script not found: $DatabaseBackupScript"
    }

    Write-Log "Starting Chama htdocs backup."
    Write-BackupStatus "running" "starting" 5 "Starting Chama htdocs backup." $copyResults
    Write-Log "Creating latest database dump before zipping htdocs."
    Write-BackupStatus "running" "database_backup" 15 "Creating latest database dump before zipping htdocs." $copyResults

    $dbOutputArg = "--output=$DatabaseSql"
    $dbMetadataArg = "--metadata=$DatabaseJson"
    $phpOutput = & $PhpExe $DatabaseBackupScript $dbOutputArg $dbMetadataArg "--fail-on-integrity" 2>&1
    $phpExitCode = $LASTEXITCODE

    foreach ($line in $phpOutput) {
        Write-Log ([string]$line)
    }

    if ($phpExitCode -ne 0) {
        throw "Database backup failed with exit code $phpExitCode."
    }

    Write-BackupStatus "running" "database_verified" 35 "Database dump completed and ledger integrity passed." $copyResults

    if (Test-Path -LiteralPath $TempZip -PathType Leaf) {
        Remove-Item -LiteralPath $TempZip -Force
    }

    Write-Log "Creating zip file: $TempZip"
    Write-BackupStatus "running" "zipping" 45 "Creating Chama.zip from htdocs." $copyResults
    Add-Type -AssemblyName System.IO.Compression
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $skippedZipFiles = @(New-BackupZip $SourcePath $TempZip)

    if ($skippedZipFiles.Count -gt 0) {
        Write-Log ("Skipped volatile backup files: " + ($skippedZipFiles -join ", "))
    }

    if (-not (Test-Path -LiteralPath $TempZip -PathType Leaf)) {
        throw "Zip file was not created: $TempZip"
    }

    $localHash = Get-FileHash -LiteralPath $TempZip -Algorithm SHA256
    Write-BackupStatus "running" "copying" 60 "Zip created. Copying to configured cloud accounts." $copyResults

    $destinationCount = $DriveBackupFolders.Count
    $destinationIndex = 0
    foreach ($DriveBackupFolder in $DriveBackupFolders) {
        $destinationIndex++
        $DriveZip = Join-Path $DriveBackupFolder $ZipName
        $DatedDriveZip = Join-Path $DriveBackupFolder $DatedZipName
        $destinationIdentity = Get-BackupDestinationIdentity $DriveBackupFolder
        $destinationProgress = 60 + [int](($destinationIndex - 1) / [Math]::Max(1, $destinationCount) * 30)

        try {
            Invoke-CloudDriveOperation -Description "Preparing cloud backup folder $DriveBackupFolder" -Operation {
                Ensure-BackupDestinationFolder $DriveBackupFolder
            } | Out-Null

            Write-Log "Copying rolling backup to cloud drive: $DriveZip"
            Write-BackupStatus "running" "copying" $destinationProgress "Copying backup to $DriveBackupFolder." $copyResults
            Invoke-CloudDriveOperation -Description "Copying rolling backup to $DriveZip" -Operation {
                Copy-Item -LiteralPath $TempZip -Destination $DriveZip -Force
            } | Out-Null

            $driveHash = Invoke-CloudDriveOperation -Description "Verifying rolling backup at $DriveZip" -Operation {
                Get-FileHash -LiteralPath $DriveZip -Algorithm SHA256
            }

            if ($localHash.Hash -ne $driveHash.Hash) {
                throw "Copied rolling zip hash does not match the local zip hash."
            }

            $datedCopyPath = $null

            if (-not $SkipDatedCopy) {
                Write-Log "Copying dated backup to cloud drive: $DatedDriveZip"
                Invoke-CloudDriveOperation -Description "Copying dated backup to $DatedDriveZip" -Operation {
                    Copy-Item -LiteralPath $TempZip -Destination $DatedDriveZip -Force
                } | Out-Null

                $datedHash = Invoke-CloudDriveOperation -Description "Verifying dated backup at $DatedDriveZip" -Operation {
                    Get-FileHash -LiteralPath $DatedDriveZip -Algorithm SHA256
                }

                if ($localHash.Hash -ne $datedHash.Hash) {
                    throw "Copied dated zip hash does not match the local zip hash."
                }

                $datedCopyPath = $DatedDriveZip
            }

            $driveZipItem = Get-Item -LiteralPath $DriveZip
            $storage = Get-DriveStorageStats $DriveBackupFolder
            $copyResults += [pscustomobject][ordered]@{
                backup_folder = $DriveBackupFolder
                provider = $destinationIdentity.provider
                account_email = $destinationIdentity.account_email
                account_label = $destinationIdentity.account_label
                rolling_zip = $DriveZip
                dated_zip = $datedCopyPath
                zip_size_bytes = $driveZipItem.Length
                sha256 = $driveHash.Hash
                storage = $storage
                status = "ok"
                error = $null
            }

            Write-Log "Verified cloud backup: $DriveZip"
            Write-BackupStatus "running" "copying" ($destinationProgress + 8) "Verified backup at $DriveBackupFolder." $copyResults
        } catch {
            $copyResults += [pscustomobject][ordered]@{
                backup_folder = $DriveBackupFolder
                provider = $destinationIdentity.provider
                account_email = $destinationIdentity.account_email
                account_label = $destinationIdentity.account_label
                rolling_zip = $DriveZip
                dated_zip = if ($SkipDatedCopy) { $null } else { $DatedDriveZip }
                zip_size_bytes = $null
                sha256 = $null
                storage = Get-DriveStorageStats $DriveBackupFolder
                status = "failed"
                error = $_.Exception.Message
            }

            Write-Log ("Backup copy failed for " + $DriveBackupFolder + ": " + $_.Exception.Message)
            Write-BackupStatus "running" "copying" ($destinationProgress + 8) "Backup copy failed for $DriveBackupFolder." $copyResults $_.Exception.Message
        }
    }

    $manifest = [ordered]@{
        generated_at = (Get-Date).ToString("yyyy-MM-dd HH:mm:ss")
        source_path = $SourcePath
        temp_zip = $TempZip
        rolling_zip_name = $ZipName
        dated_zip_name = if ($SkipDatedCopy) { $null } else { $DatedZipName }
        sha256 = $localHash.Hash
        database_sql = $DatabaseSql
        database_metadata = $DatabaseJson
        destinations = $copyResults
    }

    foreach ($successfulCopy in @($copyResults | Where-Object { $_.status -eq "ok" })) {
        $manifestPath = Join-Path $successfulCopy.backup_folder "Chama-backup-manifest.json"
        $manifest | ConvertTo-Json -Depth 5 | Set-Content -LiteralPath $manifestPath -Encoding UTF8
    }

    $failedCopies = @($copyResults | Where-Object { $_.status -ne "ok" })

    if ($failedCopies.Count -gt 0) {
        throw "Backup finished, but one or more cloud destinations failed. Review the log: $LogPath"
    }

    Write-BackupStatus "success" "completed" 100 "Backup completed successfully for all configured cloud accounts." $copyResults
    Add-BackupHistory @{
        run_id = $RunId
        state = "success"
        started_at = $RunStartedAt.ToString("yyyy-MM-dd HH:mm:ss")
        finished_at = (Get-Date).ToString("yyyy-MM-dd HH:mm:ss")
        rolling_zip_name = $ZipName
        dated_zip_name = if ($SkipDatedCopy) { $null } else { $DatedZipName }
        zip_size_bytes = (Get-Item -LiteralPath $TempZip).Length
        sha256 = $localHash.Hash
        destinations = $copyResults
        error = $null
    }

    Write-Log "Backup completed successfully for all configured cloud accounts."
    Exit-BackupRunLock $runLockStream
    exit 0
} catch {
    $tempZipSize = $null
    $tempZipHash = $null

    if (Test-Path -LiteralPath $TempZip -PathType Leaf) {
        try {
            $tempZipSize = (Get-Item -LiteralPath $TempZip).Length
            $tempZipHash = (Get-FileHash -LiteralPath $TempZip -Algorithm SHA256).Hash
        } catch {
            $tempZipHash = $null
        }
    }

    Write-BackupStatus "failed" "failed" 100 ("Backup failed: " + $_.Exception.Message) $copyResults $_.Exception.Message
    Add-BackupHistory @{
        run_id = $RunId
        state = "failed"
        started_at = $RunStartedAt.ToString("yyyy-MM-dd HH:mm:ss")
        finished_at = (Get-Date).ToString("yyyy-MM-dd HH:mm:ss")
        rolling_zip_name = $ZipName
        dated_zip_name = if ($SkipDatedCopy) { $null } else { $DatedZipName }
        zip_size_bytes = $tempZipSize
        sha256 = $tempZipHash
        destinations = $copyResults
        error = $_.Exception.Message
    }

    Write-Log ("Backup failed: " + $_.Exception.Message)
    Exit-BackupRunLock $runLockStream
    exit 1
}
