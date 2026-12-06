param(
    [Parameter(Mandatory = $true)][string]$MySqlBin,
    [Parameter(Mandatory = $true)][string]$Php,
    [Parameter(Mandatory = $true)][string]$BackupDirectory
)
$ErrorActionPreference = 'Stop'
$root = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '../..')).Path
$backup = [IO.Path]::GetFullPath($BackupDirectory)
$privateBase = [IO.Path]::GetFullPath((Join-Path $env:LOCALAPPDATA 'VietCinema/Backups'))
$privatePrefix = $privateBase.TrimEnd([IO.Path]::DirectorySeparatorChar) + [IO.Path]::DirectorySeparatorChar
if (-not $backup.StartsWith($privatePrefix, [StringComparison]::OrdinalIgnoreCase) -or (Test-Path -LiteralPath $backup)) {
    throw 'Provide a new directory within the local Viet Cinema backup folder.'
}
New-Item -ItemType Directory -Path $backup -Force | Out-Null
$owner = [Security.Principal.WindowsIdentity]::GetCurrent().User
$acl = [Security.AccessControl.DirectorySecurity]::new()
$acl.SetOwner($owner)
$acl.SetAccessRuleProtection($true, $false)
$acl.AddAccessRule([Security.AccessControl.FileSystemAccessRule]::new($owner, 'FullControl', 'ContainerInherit,ObjectInherit', 'None', 'Allow'))
Set-Acl -LiteralPath $backup -AclObject $acl
$actual = Get-Acl -LiteralPath $backup
if (-not $actual.AreAccessRulesProtected -or @($actual.GetAccessRules($true, $true, [Security.Principal.SecurityIdentifier]) |
    Where-Object { $_.IdentityReference -ne $owner }).Count -ne 0) {
    throw 'The backup directory is not private to the operating user.'
}
& $Php (Join-Path $PSScriptRoot 'backup.php') $backup $MySqlBin
if ($LASTEXITCODE -ne 0) { throw 'The database backup did not pass verification.' }

Add-Type -AssemblyName System.Security.Cryptography.ProtectedData
$envFile = Join-Path $root '.env'
$original = [IO.File]::ReadAllBytes($envFile)
$encrypted = [Security.Cryptography.ProtectedData]::Protect($original, $null, 'CurrentUser')
$encryptedFile = Join-Path $backup 'local-config.env.dpapi'
[IO.File]::WriteAllBytes($encryptedFile, $encrypted)
$decoded = [Security.Cryptography.ProtectedData]::Unprotect([IO.File]::ReadAllBytes($encryptedFile), $null, 'CurrentUser')
if ([Convert]::ToHexString([Security.Cryptography.SHA256]::HashData($original)) -ne
    [Convert]::ToHexString([Security.Cryptography.SHA256]::HashData($decoded))) {
    throw 'The local configuration backup could not be verified.'
}

Add-Type -AssemblyName System.IO.Compression.FileSystem
$assetResult = [ordered]@{}
foreach ($entry in @(@('public/assets/images','site-images.zip'), @('storage/uploads/posters','uploaded-posters.zip'))) {
    $source = Join-Path $root $entry[0]
    if (-not (Test-Path -LiteralPath $source -PathType Container)) {
        $assetResult[$entry[0]] = [ordered]@{file_count=0; absent=$true}
        continue
    }
    $zip = Join-Path $backup $entry[1]
    [IO.Compression.ZipFile]::CreateFromDirectory($source, $zip)
    $archive = [IO.Compression.ZipFile]::OpenRead($zip)
    try {
        $entries = @{}
        foreach ($file in $archive.Entries) {
            if (-not $file.Name) { continue }
            $entryStream = $file.Open()
            try { $entries[$file.FullName.Replace('\','/')] = (Get-FileHash -InputStream $entryStream).Hash }
            finally { $entryStream.Dispose() }
        }
        $files = @(Get-ChildItem -LiteralPath $source -Recurse -File -Force)
        foreach ($file in $files) {
            $key = $file.FullName.Substring($source.Length+1).Replace('\','/')
            if ($entries[$key] -ne (Get-FileHash -LiteralPath $file.FullName).Hash) { throw 'An image differs from its backup.' }
        }
        if ($entries.Count -ne $files.Count) { throw 'Image backup count mismatch.' }
        $assetResult[$entry[0]] = [ordered]@{file_count=$files.Count; archive=$entry[1]; sha256=(Get-FileHash -LiteralPath $zip).Hash}
    } finally { $archive.Dispose() }
}

[ordered]@{
    created_utc = [DateTime]::UtcNow.ToString('o')
    access = 'Windows current user only'
    configuration = [ordered]@{encrypted='DPAPI CurrentUser'; verified=$true; sha256=(Get-FileHash -LiteralPath $encryptedFile).Hash}
    image_backups = $assetResult
} | ConvertTo-Json -Depth 8 | Set-Content -LiteralPath (Join-Path $backup 'local-backup-manifest.json') -Encoding utf8NoBOM
Write-Output 'Local configuration verified and image archives checked against the current files.'
