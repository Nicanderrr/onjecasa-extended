$ErrorActionPreference = 'Stop'
$script:InstallRoot = $PSScriptRoot
$script:AppRoot = Join-Path $InstallRoot 'app'
$script:Php = Join-Path $InstallRoot 'runtime\php\php.exe'
$script:DataRoot = Join-Path $InstallRoot 'data'
$script:DbPort = 33067
$env:ONJECASA_PHP_EXT = Join-Path $InstallRoot 'runtime\php\ext'
$env:ONJECASA_CA = Join-Path $InstallRoot 'runtime\php\cacert.pem'

function Write-Utf8([string]$path, [string]$value) {
    [IO.File]::WriteAllText($path, $value, (New-Object Text.UTF8Encoding($false)))
}
function Test-LocalPort([int]$port) {
    $client = New-Object Net.Sockets.TcpClient
    try { return ($client.ConnectAsync('127.0.0.1', $port).Wait(250) -and $client.Connected) }
    catch { return $false } finally { $client.Dispose() }
}
function Wait-LocalPort([int]$port) {
    $until = (Get-Date).AddSeconds(40)
    while (!(Test-LocalPort $port)) {
        if ((Get-Date) -gt $until) { throw "The local service on port $port did not start. Contact your installer." }
        if ('System.Windows.Forms.Application' -as [type]) { [Windows.Forms.Application]::DoEvents() }
        Start-Sleep -Milliseconds 150
    }
}
function Invoke-Php([string]$scriptPath, [string]$inputJson = '') {
    $info = New-Object Diagnostics.ProcessStartInfo
    $info.FileName = $Php
    $info.Arguments = '"' + $scriptPath + '"'
    $info.WorkingDirectory = $AppRoot
    $info.UseShellExecute = $false
    $info.CreateNoWindow = $true
    $info.RedirectStandardInput = $true
    $info.RedirectStandardOutput = $true
    $info.RedirectStandardError = $true
    $process = New-Object Diagnostics.Process
    $process.StartInfo = $info
    $null = $process.Start()
    $outTask = $process.StandardOutput.ReadToEndAsync()
    $errTask = $process.StandardError.ReadToEndAsync()
    $process.StandardInput.Write($inputJson)
    $process.StandardInput.Close()
    while (!$process.HasExited) {
        if ('System.Windows.Forms.Application' -as [type]) { [Windows.Forms.Application]::DoEvents() }
        Start-Sleep -Milliseconds 100
    }
    $process.WaitForExit()
    $output = $outTask.GetAwaiter().GetResult()
    $null = $errTask.GetAwaiter().GetResult()
    $exitCode = $process.ExitCode
    $process.Dispose()
    if ($exitCode -ne 0) { throw $output.Trim() }
    return $output.Trim()
}
function Start-Database {
    $dbExe = Join-Path $InstallRoot 'runtime\mysql\bin\mysqld.exe'
    $dbConfig = Join-Path $DataRoot 'my.ini'
    if (!(Test-Path -LiteralPath $dbConfig)) { throw 'Finish ONJECASA Setup before opening the shop.' }
    if (Test-LocalPort $DbPort) {
        $owned = Get-CimInstance Win32_Process -Filter "Name='mysqld.exe'" | Where-Object { $_.ExecutablePath -eq $dbExe }
        if (!$owned) { throw "Port $DbPort is already in use by another application." }
        return
    }
    $null = Start-Process -FilePath $dbExe -ArgumentList ('--defaults-file="' + $dbConfig + '"') -WorkingDirectory $DataRoot -WindowStyle Hidden -PassThru
    Wait-LocalPort $DbPort
}
function Initialize-Database {
    $null = New-Item -ItemType Directory -Force $DataRoot
    $secretPath = Join-Path $DataRoot 'db-secret'
    if (!(Test-Path -LiteralPath $secretPath)) {
        $bytes = New-Object byte[] 32
        $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
        $rng.GetBytes($bytes); $rng.Dispose()
        Write-Utf8 $secretPath ([BitConverter]::ToString($bytes).Replace('-', '').ToLowerInvariant())
    }
    $secret = [IO.File]::ReadAllText($secretPath)
    $dbData = Join-Path $DataRoot 'mysql'
    if (!(Test-Path -LiteralPath (Join-Path $dbData 'mysql'))) {
        $init = Join-Path $InstallRoot 'runtime\mysql\bin\mysql_install_db.exe'
        $proc = Start-Process -FilePath $init -ArgumentList @('--datadir="' + $dbData + '"', '--password=' + $secret, '--port=' + $DbPort, '--silent') -WorkingDirectory (Split-Path $init -Parent) -WindowStyle Hidden -PassThru
        while (!$proc.HasExited) { if ('System.Windows.Forms.Application' -as [type]) { [Windows.Forms.Application]::DoEvents() }; Start-Sleep -Milliseconds 150 }
        $proc.WaitForExit()
        if ($proc.ExitCode -ne 0) { throw 'Could not create the local database. Contact your installer; existing data has not been removed.' }
    }
    $baseDir = (Join-Path $InstallRoot 'runtime/mysql').Replace('\','/')
    $dataDir = $dbData.Replace('\','/')
    Write-Utf8 (Join-Path $DataRoot 'my.ini') "[mysqld]`nbasedir=$baseDir`ndatadir=$dataDir`nport=$DbPort`nbind-address=127.0.0.1`ncharacter-set-server=utf8mb4`ncollation-server=utf8mb4_unicode_ci`nmax_allowed_packet=64M`n"
    Write-Utf8 (Join-Path $DataRoot 'client.ini') "[client]`nuser=root`npassword=$secret`nhost=127.0.0.1`nport=$DbPort`n"
    Start-Database
}
