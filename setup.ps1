param(
    [ValidateSet('Demo', 'Rich')][string]$Profile = 'Rich',
    [ValidateSet('Check', 'DryRun', 'Install', 'UpgradeCheck', 'AuditCurrent')][string]$Action = 'Check',
    [string]$MySqlBin,
    [string]$Php = 'php',
    [ValidateRange(1024, 65535)][int]$MySqlPort = 33630,
    [ValidateRange(0, 65535)][int]$WebPort = 0
)

$ErrorActionPreference = 'Stop'
$vcPhp = (Get-Command $Php -CommandType Application).Source
$vcAudit = Join-Path $PSScriptRoot 'database/seeds/rich-audit.php'

if ($Action -eq 'AuditCurrent') {
    & $vcPhp $vcAudit current
    exit $LASTEXITCODE
}
if ($Action -in @('Check', 'DryRun')) {
    if ($Profile -eq 'Demo') {
        & $vcPhp $vcAudit standard
    } else {
        & $vcPhp $vcAudit ($Action.ToLowerInvariant())
    }
    exit $LASTEXITCODE
}

if ([string]::IsNullOrWhiteSpace($MySqlBin)) { throw 'Specify -MySqlBin for installation.' }
$vcLauncher = Join-Path $PSScriptRoot 'tests/Integration/Database/run.ps1'
if ($Action -eq 'UpgradeCheck') {
    if ($WebPort -ne 0) { throw '-UpgradeCheck runs MySQL in isolation without starting a website.' }
    & $vcLauncher -MySqlBin $MySqlBin -Php $vcPhp -Port $MySqlPort -Upgrade
    exit $LASTEXITCODE
}
if ($Profile -eq 'Demo' -and $WebPort -ne 0) { throw '-WebPort is available with the Rich profile.' }
if ($Profile -eq 'Rich') {
    & $vcPhp $vcAudit check
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}

$vcOldApp = $env:VC_DEV_DB_PASSWORD
$vcOldDemo = $env:VC_DEMO_PASSWORD
try {
    if ([string]::IsNullOrEmpty($env:VC_DEV_DB_PASSWORD)) {
        $env:VC_DEV_DB_PASSWORD = [Guid]::NewGuid().ToString('N')
    }
    if ([string]::IsNullOrEmpty($env:VC_DEMO_PASSWORD)) {
        $vcSecret = Read-Host 'Choose a password for the demo accounts (12 to 72 bytes)' -AsSecureString
        $vcPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($vcSecret)
        try { $env:VC_DEMO_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($vcPointer) }
        finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($vcPointer) }
    }
    $vcBytes = [Text.Encoding]::UTF8.GetByteCount([string]$env:VC_DEMO_PASSWORD)
    if ($vcBytes -lt 12 -or $vcBytes -gt 72) { throw 'The demo password requires 12 to 72 UTF-8 bytes.' }
    if ($Profile -eq 'Rich') {
        & $vcLauncher -MySqlBin $MySqlBin -Php $vcPhp -Port $MySqlPort -Rich -WebPort $WebPort
    } else {
        & $vcLauncher -MySqlBin $MySqlBin -Php $vcPhp -Port $MySqlPort -Dev
    }
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
} finally {
    [Environment]::SetEnvironmentVariable('VC_DEMO_PASSWORD', $vcOldDemo)
    [Environment]::SetEnvironmentVariable('VC_DEV_DB_PASSWORD', $vcOldApp)
}
