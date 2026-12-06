param(
    [Parameter(Mandatory = $true)][string]$MySqlBin,
    [Parameter(Mandatory = $true)][string]$Php,
    [ValidateRange(1024, 65535)][int]$Port = 33630,
    [switch]$SchemaOnly,
    [switch]$Upgrade,
    [switch]$Dev,
    [switch]$Premium,
    [switch]$Rich,
    [switch]$Integration,
    [switch]$ManualPayment,
    [switch]$PaymentRestore,
    [string]$BackupDirectory,
    [ValidateRange(0, 65535)][int]$WebPort = 0
)
$ErrorActionPreference = 'Stop'
if ($Port -eq 3306) { throw 'Use an isolated port other than 3306.' }
# The embedded quoting below supports paths with spaces in Windows PowerShell and Start-Process.
$PSNativeCommandArgumentPassing = 'Legacy'
if ([int][bool]$SchemaOnly + [int][bool]$Dev + [int][bool]$Upgrade + [int][bool]$Premium + [int][bool]$Rich + [int][bool]$Integration + [int][bool]$ManualPayment + [int][bool]$PaymentRestore -gt 1) {
    throw 'Choose only one database launcher mode.'
}
if ($WebPort -ne 0 -and (-not $Rich -or $WebPort -lt 1024 -or $WebPort -in @(8003, $Port))) {
    throw '-WebPort is available for Rich Catalog on a separate local port other than 8003.'
}
$phpExe = (Get-Command $Php -CommandType Application).Source
$mysql = (Resolve-Path -LiteralPath (Join-Path $MySqlBin 'mysql.exe')).Path
$mysqld = (Resolve-Path -LiteralPath (Join-Path $MySqlBin 'mysqld.exe')).Path
$mysqlBase = Split-Path (Split-Path $mysqld -Parent) -Parent
$serverVersion = & $mysqld --no-defaults --version
$clientVersion = & $mysql --no-defaults --version
if ($serverVersion -notmatch 'Ver 8\.0\.30 ' -or $clientVersion -notmatch 'Ver 8\.0\.30 ') {
    throw 'BLOCKED: MySQL Community server and client 8.0.30 required for baseline verification.'
}
Write-Output $serverVersion, $clientVersion
& $phpExe --ri pdo_mysql
if ($LASTEXITCODE -ne 0) { throw 'BLOCKED: pdo_mysql is unavailable.' }
$listener = [Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback, $Port)
try { $listener.Start() }
catch { throw "BLOCKED: loopback port $Port is unavailable." }
finally { $listener.Stop() }

$tempDir = [IO.Path]::GetTempPath()
if ($Integration -or $PaymentRestore) {
    if ([string]::IsNullOrWhiteSpace($BackupDirectory)) { throw 'A verified private backup directory is required for rehearsal.' }
    $tempDir = (Resolve-Path -LiteralPath $BackupDirectory).Path
    $privateRoot = [IO.Path]::GetFullPath((Join-Path $env:LOCALAPPDATA 'VietCinema/Backups')) + [IO.Path]::DirectorySeparatorChar
    $owner = [Security.Principal.WindowsIdentity]::GetCurrent().User
    $privateFolder = [IO.DirectoryInfo]::new($tempDir)
    $acl = if ($PSVersionTable.PSEdition -eq 'Desktop') { $privateFolder.GetAccessControl() }
        else { [IO.FileSystemAclExtensions]::GetAccessControl($privateFolder) }
    if (-not $tempDir.StartsWith($privateRoot, [StringComparison]::OrdinalIgnoreCase) -or -not $acl.AreAccessRulesProtected -or
        @($acl.GetAccessRules($true, $true, [Security.Principal.SecurityIdentifier]) |
            Where-Object { $_.IdentityReference -ne $owner }).Count -ne 0) {
        throw 'The restored database must stay inside the protected local backup folder.'
    }
}
$runId = [Guid]::NewGuid().ToString('N')
$runDir = Join-Path $tempDir "mysql-test-$runId"
New-Item -ItemType Directory -Path $runDir | Out-Null
$dataDir = Join-Path $runDir 'data'
$errorLog = Join-Path $runDir 'mysql.log'
$pidFile = Join-Path $runDir 'mysql.pid'
$initFile = Join-Path $runDir 'init.tmp'
$server = $null
$web = $null
$webVariables = @('DB_DSN', 'DB_USERNAME', 'DB_PASSWORD', 'APP_ENV', 'SESSION_SECURE', 'VC_PAYMENT_MODE')
$savedWeb = @{}
$testAccountVariables = @('VC_TEST_PORT', 'VC_TEST_DATADIR', 'VC_TEST_PID_FILE', 'VC_TEST_PID', 'VC_TEST_ROOT_PASSWORD', 'VC_INTEGRATION_BACKUP', 'VC_INTEGRATION_MYSQL')
$savedVariables = @{}
foreach ($name in $testAccountVariables) { $savedVariables[$name] = [Environment]::GetEnvironmentVariable($name) }
$common = @('--no-defaults', "--basedir=""$mysqlBase""", "--datadir=""$dataDir""", "--log-error=""$errorLog""",
    '--lower-case-table-names=1', "--tmpdir=""$runDir""")
try {
    & $mysqld @common --initialize-insecure
    if ($LASTEXITCODE -ne 0 -or -not (Test-Path -LiteralPath (Join-Path $dataDir 'mysql.ibd'))) {
        throw "BLOCKED: MySQL could not initialize the new data directory. See $errorLog"
    }
    $rootPassword = [Guid]::NewGuid().ToString('N') + [Guid]::NewGuid().ToString('N')
    Set-Content -LiteralPath $initFile -Encoding ASCII -Value @(
        "ALTER USER 'root'@'localhost' IDENTIFIED BY '$rootPassword';"
        "CREATE USER 'vc_runner'@'127.0.0.1' IDENTIFIED BY '$rootPassword';"
        "GRANT ALL PRIVILEGES ON *.* TO 'vc_runner'@'127.0.0.1' WITH GRANT OPTION;"
    )
    $options = $common + @("--pid-file=""$pidFile""", "--init-file=""$initFile""", "--port=$Port",
        '--bind-address=127.0.0.1', '--mysqlx=OFF', '--skip-name-resolve', '--default-time-zone=+00:00',
        '--local-infile=OFF', '--skip-log-bin', '--general-log=OFF', '--slow-query-log=OFF')
    $server = Start-Process -FilePath $mysqld -ArgumentList $options -PassThru -WindowStyle Hidden
    $env:VC_TEST_PORT = "$Port"
    $env:VC_TEST_DATADIR = $dataDir
    $env:VC_TEST_PID_FILE = $pidFile
    $deadline = [DateTime]::UtcNow.AddSeconds(20)
    do {
        if (Test-Path -LiteralPath $pidFile) {
            $mysqlPid = (Get-Content -Raw -LiteralPath $pidFile).Trim()
            if ($mysqlPid -match '^[0-9]+$') {
                $mysqlProcess = Get-Process -Id ([int]$mysqlPid) -ErrorAction SilentlyContinue
                if ($mysqlProcess -and $mysqlProcess.Path -eq $mysqld) {
                    $server = $mysqlProcess
                    break
                }
            }
        }
        Start-Sleep -Milliseconds 100
    } while ([DateTime]::UtcNow -lt $deadline)
    if (-not $mysqlProcess -or $mysqlProcess.Path -ne $mysqld) {
        throw "BLOCKED: could not resolve the launched MySQL process from its PID file. See $errorLog"
    }
    $env:VC_TEST_PID = "$($server.Id)"
    $env:VC_TEST_ROOT_PASSWORD = $rootPassword
    $runner = Join-Path $PSScriptRoot 'run.php'
    & $phpExe $runner ready
    if ($LASTEXITCODE -ne 0) { throw "BLOCKED: isolated MySQL identity or access could not be verified. See $errorLog" }
    Remove-Item -LiteralPath $initFile
    if ($Integration -or $PaymentRestore) {
        $env:VC_INTEGRATION_BACKUP = $tempDir
        $env:VC_INTEGRATION_MYSQL = $mysql
    }
    $mode = if ($Integration) { 'catalog-rehearsal' } elseif ($PaymentRestore) { 'payment-rehearsal' } elseif ($ManualPayment) { 'manual-payment-test' } elseif ($SchemaOnly) { 'schema' } elseif ($Upgrade) { 'upgrade' } elseif ($Dev) { 'dev' } elseif ($Premium) { 'premium' } elseif ($Rich) { 'rich' } else { 'test' }
    & $phpExe $runner $mode
    if ($LASTEXITCODE -ne 0) { throw 'Database run failed. See the result above.' }
    if ($WebPort -ne 0) {
        $vcListener = [Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback, $WebPort)
        try { $vcListener.Start() } finally { $vcListener.Stop() }
        foreach ($key in $webVariables) { $savedWeb[$key] = [Environment]::GetEnvironmentVariable($key) }
        $env:DB_DSN = "mysql:host=127.0.0.1;port=$Port;dbname=viet_cinema_rich_demo;charset=utf8mb4"
        $env:DB_USERNAME = 'vc_app'
        $env:DB_PASSWORD = $env:VC_DEV_DB_PASSWORD
        $env:APP_ENV = 'local'
        $env:VC_PAYMENT_MODE = 'mock'
        $env:SESSION_SECURE = 'false'
        $projectRoot = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '../../..')).Path
        $publicRoot = Join-Path $projectRoot 'public'
        $entry = Join-Path $publicRoot 'index.php'
        $web = Start-Process -FilePath $phpExe -ArgumentList @('-S', "127.0.0.1:$WebPort", '-t', ('"{0}"' -f $publicRoot), ('"{0}"' -f $entry)) `
            -WorkingDirectory $projectRoot -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $runDir 'web-out.log') `
            -RedirectStandardError (Join-Path $runDir 'web-error.log')
        $ready = $false
        for ($attempt = 0; $attempt -lt 25 -and -not $web.HasExited; $attempt++) {
            try {
                if ((Invoke-WebRequest -UseBasicParsing "http://127.0.0.1:$WebPort/health" -TimeoutSec 1).StatusCode -eq 200) { $ready = $true; break }
            } catch { Start-Sleep -Milliseconds 120 }
        }
        if (-not $ready) { throw 'Rich preview did not start. See web-error.log.' }
        Write-Output "Rich Catalog: http://127.0.0.1:$WebPort"
    }
    if ($Dev -or $Premium -or $Rich -or $Integration -or $ManualPayment) { $null = Read-Host 'Press Enter to shut down this isolated instance' }
} finally {
    if ($null -ne $web -and -not $web.HasExited) { Stop-Process -InputObject $web }
    foreach ($key in $savedWeb.Keys) { [Environment]::SetEnvironmentVariable($key, $savedWeb[$key]) }
    if (Test-Path -LiteralPath $initFile) { Remove-Item -LiteralPath $initFile }
    if ($null -ne $server -and -not $server.HasExited) {
        & $phpExe (Join-Path $PSScriptRoot 'run.php') shutdown
        if (-not $server.WaitForExit(10000)) { Stop-Process -InputObject $server }
    }
    foreach ($name in $testAccountVariables) { [Environment]::SetEnvironmentVariable($name, $savedVariables[$name]) }
    Write-Output "Isolated run directory: $runDir"
}
