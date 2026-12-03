param([switch]$NoBrowser, [switch]$NoUi)
$ErrorActionPreference = 'Stop'
$root = Split-Path (Split-Path $PSScriptRoot -Parent) -Parent
$xampp = Split-Path (Split-Path $root -Parent) -Parent
$url = 'http://127.0.0.1:8000'
$mutex = New-Object System.Threading.Mutex($false, 'Local\ONJECASA-Desktop-Start')
$locked = $false
$window = $null
function Update-Status([string]$text) {
    if ($NoUi) { Write-Output $text } else {
        $label.Text = $text
        [System.Windows.Forms.Application]::DoEvents()
    }
}
function Test-Port([int]$port) {
    $client = New-Object System.Net.Sockets.TcpClient
    try {
        $task = $client.ConnectAsync('127.0.0.1', $port)
        return ($task.Wait(200) -and $client.Connected)
    } catch { return $false } finally { $client.Dispose() }
}
function Wait-Port([int]$port, [string]$name) {
    $deadline = (Get-Date).AddSeconds(30)
    while (!(Test-Port $port)) {
        if ((Get-Date) -gt $deadline) { throw "$name did not start. Please ask your installer to check XAMPP and its logs." }
        if (!$NoUi) { [System.Windows.Forms.Application]::DoEvents() }
        Start-Sleep -Milliseconds 200
    }
}
function Start-ServiceProgram([string]$name, [string]$exe, [string]$arguments, [int]$port) {
    Update-Status "Starting $name..."
    $running = @(Get-CimInstance Win32_Process -Filter ("Name='" + [IO.Path]::GetFileName($exe) + "'") | Where-Object { $_.ExecutablePath -eq $exe })
    if (!$running.Count) {
        if (Test-Port $port) { throw "Port $port is being used by another program. Please ask your installer to check it." }
        $options = @{ FilePath = $exe; WorkingDirectory = $xampp; WindowStyle = 'Hidden'; PassThru = $true }
        if ($arguments) { $options.ArgumentList = $arguments }
        $null = Start-Process @options
    }
    Wait-Port $port $name
}
try {
    try { $locked = $mutex.WaitOne(0) } catch [System.Threading.AbandonedMutexException] { $locked = $true }
    if (!$locked) { exit 0 }
    if (!$NoUi) {
        Add-Type -AssemblyName System.Windows.Forms
        Add-Type -AssemblyName System.Drawing
        [System.Windows.Forms.Application]::EnableVisualStyles()
        $window = New-Object System.Windows.Forms.Form
        $window.Text = 'Starting ONJECASA'
        $window.ClientSize = New-Object System.Drawing.Size(450, 150)
        $window.StartPosition = 'CenterScreen'
        $window.FormBorderStyle = 'FixedDialog'
        $window.ControlBox = $false
        $label = New-Object System.Windows.Forms.Label
        $label.SetBounds(24, 25, 402, 60)
        $label.Font = New-Object System.Drawing.Font('Segoe UI', 11)
        $bar = New-Object System.Windows.Forms.ProgressBar
        $bar.SetBounds(24, 100, 402, 22)
        $bar.Style = 'Marquee'
        $window.Controls.AddRange(@($label, $bar))
        $window.Show()
    }
    $php = Join-Path $xampp 'php\php.exe'
    $router = Join-Path $root 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
    foreach ($required in @($php, $router, (Join-Path $root '.env'), (Join-Path $xampp 'xampp-control.exe'))) {
        if (!(Test-Path -LiteralPath $required)) { throw 'The local installation is incomplete. Please contact your installer.' }
    }
    Start-ServiceProgram 'Apache' (Join-Path $xampp 'apache\bin\httpd.exe') '' 80
    Start-ServiceProgram 'MySQL' (Join-Path $xampp 'mysql\bin\mysqld.exe') '--defaults-file=mysql\bin\my.ini --standalone' 3306
    if (!(Get-Process -Name 'xampp-control' -ErrorAction SilentlyContinue)) {
        # The user explicitly requested the visible XAMPP control panel.
        $null = Start-Process -FilePath (Join-Path $xampp 'xampp-control.exe') -WorkingDirectory $xampp -WindowStyle Normal
    }
    Update-Status 'Starting ONJECASA...'
    if (Test-Port 8000) {
        $listeners = @(Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction Stop)
        $owned = $false
        foreach ($listener in $listeners) {
            $server = Get-CimInstance Win32_Process -Filter "ProcessId=$($listener.OwningProcess)"
            if ($server.ExecutablePath -eq $php -and $server.CommandLine.Contains($router)) { $owned = $true }
        }
        if (!$owned) { throw 'Port 8000 is already used by another server. Please ask your installer to stop it, then try again.' }
    } else {
        $logs = Join-Path $root 'storage\logs'
        $null = Start-Process -FilePath $php -ArgumentList @('-S', '127.0.0.1:8000', ('"' + $router + '"')) -WorkingDirectory (Join-Path $root 'public') -WindowStyle Hidden -RedirectStandardOutput (Join-Path $logs 'desktop-server.log') -RedirectStandardError (Join-Path $logs 'desktop-server-error.log') -PassThru
        Wait-Port 8000 'ONJECASA'
    }
    Update-Status 'Checking the project...'
    $response = Invoke-WebRequest -Uri "$url/up" -UseBasicParsing -TimeoutSec 20
    if ($response.StatusCode -ne 200) { throw 'The project is running but needs attention. Please contact your installer.' }
    if (!$NoBrowser) { Start-Process $url }
    Update-Status "ONJECASA is ready at $url"
} catch {
    $message = $_.Exception.Message
    if ($NoUi) { Write-Output $message } else {
        if ($window) { $window.Hide() }
        $shell = New-Object -ComObject WScript.Shell
        $null = $shell.Popup("ONJECASA could not open.`r`n`r`n$message", 0, 'ONJECASA', 48)
    }
    exit 1
} finally {
    if ($window) { $window.Dispose() }
    if ($locked) { $mutex.ReleaseMutex() }
    $mutex.Dispose()
}
