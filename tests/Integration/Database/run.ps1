param(
    [Parameter(Mandatory = $true)][string]$MySqlBin,
    [Parameter(Mandatory = $true)][string]$Php,
    [ValidateRange(1024, 65535)][int]$Port = 33630,
    [switch]$SchemaOnly,
    [switch]$Upgrade,
    [switch]$Dev
)
$ErrorActionPreference = 'Stop'
if ($Port -eq 3306) { throw 'Use an isolated port other than 3306.' }
# The embedded quoting below supports paths with spaces in Windows PowerShell and Start-Process.
$PSNativeCommandArgumentPassing = 'Legacy'
if ([int][bool]$SchemaOnly + [int][bool]$Dev + [int][bool]$Upgrade -gt 1) {
    throw 'Choose only one of -SchemaOnly, -Upgrade or -Dev.'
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
$runId = [Guid]::NewGuid().ToString('N')
$runDir = Join-Path $tempDir "mysql-test-$runId"
New-Item -ItemType Directory -Path $runDir | Out-Null
$dataDir = Join-Path $runDir 'data'
$errorLog = Join-Path $runDir 'mysql.log'
$pidFile = Join-Path $runDir 'mysql.pid'
$initFile = Join-Path $runDir 'init.tmp'
$server = $null
$testAccountVariables = @('VC_TEST_PORT', 'VC_TEST_DATADIR', 'VC_TEST_PID_FILE', 'VC_TEST_PID', 'VC_TEST_ROOT_PASSWORD')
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
    $mode = if ($SchemaOnly) { 'schema' } elseif ($Upgrade) { 'upgrade' } elseif ($Dev) { 'dev' } else { 'test' }
    & $phpExe $runner $mode
    if ($LASTEXITCODE -ne 0) { throw 'Database run failed. See the result above.' }
    if ($Dev) { $null = Read-Host 'Press Enter to shut down this MySQL instance' }
} finally {
    if (Test-Path -LiteralPath $initFile) { Remove-Item -LiteralPath $initFile }
    if ($null -ne $server -and -not $server.HasExited) {
        & $phpExe (Join-Path $PSScriptRoot 'run.php') shutdown
        if (-not $server.WaitForExit(10000)) { Stop-Process -InputObject $server }
    }
    foreach ($name in $testAccountVariables) { [Environment]::SetEnvironmentVariable($name, $savedVariables[$name]) }
    Write-Output "Isolated run directory: $runDir"
}
