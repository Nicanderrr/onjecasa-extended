param([switch]$NoBrowser, [switch]$NoUi)
. "$PSScriptRoot\Runtime.ps1"
if (!(Test-Path -LiteralPath (Join-Path $DataRoot 'configured'))) {
    if ($NoUi) { throw 'First-time setup is required.' }
    & "$PSScriptRoot\Setup.ps1"
    if (!(Test-Path -LiteralPath (Join-Path $DataRoot 'configured'))) { exit 1 }
}
$mutex = New-Object Threading.Mutex($false, 'Local\ONJECASA-Packaged-Start')
$locked = $false; $form = $null
try {
    try { $locked = $mutex.WaitOne(0) } catch [Threading.AbandonedMutexException] { $locked = $true }
    if (!$locked) { exit 0 }
    if (!$NoUi) {
        Add-Type -AssemblyName System.Windows.Forms
        Add-Type -AssemblyName System.Drawing
        [Windows.Forms.Application]::EnableVisualStyles()
        $form = New-Object Windows.Forms.Form
        $form.Text = 'Starting ONJECASA'; $form.ClientSize = New-Object Drawing.Size(440,140)
        $form.StartPosition = 'CenterScreen'; $form.FormBorderStyle = 'FixedDialog'; $form.ControlBox = $false
        $label = New-Object Windows.Forms.Label; $label.Text = 'Starting your local shop. Please wait...'; $label.SetBounds(24,25,390,40)
        $bar = New-Object Windows.Forms.ProgressBar; $bar.SetBounds(24,85,390,22); $bar.Style = 'Marquee'
        $form.Controls.AddRange(@($label,$bar)); $form.Show(); [Windows.Forms.Application]::DoEvents()
    }
    Start-Database
    $publicStorage = Join-Path $AppRoot 'public\storage'
    if (!(Test-Path -LiteralPath $publicStorage)) {
        $null = New-Item -ItemType Junction -Path $publicStorage -Target (Join-Path $AppRoot 'storage\app\public')
    }
    $router = Join-Path $AppRoot 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
    if (Test-LocalPort 8000) {
        $owned = Get-CimInstance Win32_Process -Filter "Name='php.exe'" | Where-Object { $_.ExecutablePath -eq $Php -and $_.CommandLine.Contains($router) }
        if (!$owned) { throw 'Another program is using port 8000. Close the other local server and try again.' }
    } else {
        $null = Start-Process -FilePath $Php -ArgumentList @('-S','127.0.0.1:8000',('"'+$router+'"')) -WorkingDirectory (Join-Path $AppRoot 'public') -WindowStyle Hidden -RedirectStandardOutput (Join-Path $DataRoot 'web.log') -RedirectStandardError (Join-Path $DataRoot 'web-error.log') -PassThru
        Wait-LocalPort 8000
    }
    $response = Invoke-WebRequest -Uri 'http://127.0.0.1:8000/up' -UseBasicParsing -TimeoutSec 30
    if ($response.StatusCode -ne 200) { throw 'The shop did not start correctly. Contact your installer.' }
    if (!$NoBrowser) { Start-Process 'http://127.0.0.1:8000/login' }
    if ($NoUi) { Write-Output 'ONJECASA ready at http://127.0.0.1:8000' }
} catch {
    if ($NoUi) { Write-Output $_.Exception.Message } else {
        if ($form) { $form.Hide() }
        $null = (New-Object -ComObject WScript.Shell).Popup($_.Exception.Message,0,'ONJECASA',48)
    }
    exit 1
} finally { if ($form) { $form.Dispose() }; if ($locked) { $mutex.ReleaseMutex() }; $mutex.Dispose() }
