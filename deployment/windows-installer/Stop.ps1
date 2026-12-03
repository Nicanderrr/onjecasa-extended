param([switch]$Quiet)
. "$PSScriptRoot\Runtime.ps1"
try {
    $syncMutex = New-Object Threading.Mutex($false, 'Local\ONJECASA-Desktop-Sync')
    $canStop = $false
    try { $canStop = $syncMutex.WaitOne(0) } catch [Threading.AbandonedMutexException] { $canStop = $true }
    if (!$canStop) { throw 'Sync is running. Wait for it to finish before stopping ONJECASA.' }
    if (!$Quiet) {
        $answer = (New-Object -ComObject WScript.Shell).Popup('Finish any sale in progress and close the shop browser tabs before continuing. Stop ONJECASA now?',0,'Stop ONJECASA',36)
        if ($answer -ne 6) { exit 0 }
    }
    $router = Join-Path $AppRoot 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
    Get-CimInstance Win32_Process -Filter "Name='php.exe'" | Where-Object { $_.ExecutablePath -eq $Php -and $_.CommandLine.Contains($router) } | ForEach-Object { Stop-Process -Id $_.ProcessId -ErrorAction Stop }
    $dbExe = Join-Path $InstallRoot 'runtime\mysql\bin\mysqld.exe'
    if (Get-CimInstance Win32_Process -Filter "Name='mysqld.exe'" | Where-Object { $_.ExecutablePath -eq $dbExe }) {
        $proc = Start-Process -FilePath (Join-Path $InstallRoot 'runtime\mysql\bin\mysqladmin.exe') -ArgumentList @('--defaults-extra-file="' + (Join-Path $DataRoot 'client.ini') + '"','shutdown') -WindowStyle Hidden -PassThru -Wait
        if ($proc.ExitCode -ne 0) { throw 'The database could not stop safely. Contact your installer.' }
    }
} catch {
    if ($Quiet) { Write-Output $_.Exception.Message } else { $null = (New-Object -ComObject WScript.Shell).Popup($_.Exception.Message,0,'ONJECASA',48) }
    exit 1
} finally { if ($canStop) { $syncMutex.ReleaseMutex() }; if ($syncMutex) { $syncMutex.Dispose() } }
