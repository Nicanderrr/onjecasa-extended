param([switch]$CheckOnly)
$ErrorActionPreference = 'Stop'
$root = Split-Path (Split-Path $PSScriptRoot -Parent) -Parent
$php = Join-Path (Split-Path (Split-Path $root -Parent) -Parent) 'php\php.exe'
$mutex = New-Object System.Threading.Mutex($false, 'Local\ONJECASA-Desktop-Sync')
$locked = $false
$script:syncWindow = $null
function Show-Loading {
    Add-Type -AssemblyName System.Windows.Forms
    Add-Type -AssemblyName System.Drawing
    [System.Windows.Forms.Application]::EnableVisualStyles()
    $script:syncWindow = New-Object System.Windows.Forms.Form
    $syncWindow.Text = 'ONJECASA Sync'
    $syncWindow.ClientSize = New-Object System.Drawing.Size(480, 235)
    $syncWindow.StartPosition = 'CenterScreen'
    $syncWindow.FormBorderStyle = 'FixedDialog'
    $syncWindow.ControlBox = $false
    $syncWindow.TopMost = $true
    $syncWindow.Font = New-Object System.Drawing.Font('Segoe UI', 11)
    $script:statusLabel = New-Object System.Windows.Forms.Label
    $statusLabel.Location = New-Object System.Drawing.Point(24, 22)
    $statusLabel.Size = New-Object System.Drawing.Size(432, 115)
    $statusLabel.Text = "Syncing sales...`r`n`r`nPlease keep this computer on and connected to the internet. This may take a few minutes."
    $script:progressBar = New-Object System.Windows.Forms.ProgressBar
    $progressBar.Location = New-Object System.Drawing.Point(24, 145)
    $progressBar.Size = New-Object System.Drawing.Size(432, 22)
    $progressBar.Style = 'Marquee'
    $progressBar.MarqueeAnimationSpeed = 30
    $script:closeButton = New-Object System.Windows.Forms.Button
    $closeButton.Text = 'Close'
    $closeButton.Location = New-Object System.Drawing.Point(356, 185)
    $closeButton.Size = New-Object System.Drawing.Size(100, 32)
    $closeButton.Enabled = $false
    $closeButton.Add_Click({ $script:syncWindow.Close() })
    $syncWindow.Controls.AddRange(@($statusLabel, $progressBar, $closeButton))
    $syncWindow.Show()
    [System.Windows.Forms.Application]::DoEvents()
}
function Show-Result([string]$message, [int]$icon = 64) {
    if ($CheckOnly) { Write-Output $message; return }
    if ($script:syncWindow -and !$syncWindow.IsDisposed) {
        $syncWindow.Text = if ($icon -eq 64) { 'ONJECASA Sync - Complete' } else { 'ONJECASA Sync - Needs attention' }
        $statusLabel.Text = $message
        $progressBar.Visible = $false
        $closeButton.Enabled = $true
        $syncWindow.ControlBox = $true
        $syncWindow.AcceptButton = $closeButton
        while (!$syncWindow.IsDisposed -and $syncWindow.Visible) {
            [System.Windows.Forms.Application]::DoEvents()
            Start-Sleep -Milliseconds 100
        }
        return
    }
    $shell = New-Object -ComObject WScript.Shell
    $null = $shell.Popup($message, 0, 'ONJECASA Sync', $icon)
}
try {
    try { $locked = $mutex.WaitOne(0) } catch [System.Threading.AbandonedMutexException] { $locked = $true }
    if (!$locked) { Show-Result 'Sync is already running. Please wait for the completion message.'; exit }
    if (!$CheckOnly) { Show-Loading }
    if (!(Test-Path -LiteralPath $php)) { throw 'PHP not found' }
    Set-Location -LiteralPath $root
    $processInfo = New-Object System.Diagnostics.ProcessStartInfo
    $processInfo.FileName = $php
    $processInfo.Arguments = '-d display_errors=0 "' + (Join-Path $PSScriptRoot 'sync.php') + '"'
    if ($CheckOnly) { $processInfo.Arguments += ' --check' }
    $processInfo.WorkingDirectory = $root
    $processInfo.UseShellExecute = $false
    $processInfo.CreateNoWindow = $true
    $processInfo.RedirectStandardOutput = $true
    $processInfo.RedirectStandardError = $true
    $process = New-Object System.Diagnostics.Process
    $process.StartInfo = $processInfo
    $null = $process.Start()
    $outputTask = $process.StandardOutput.ReadToEndAsync()
    $errorTask = $process.StandardError.ReadToEndAsync()
    while (!$process.HasExited) {
        if (!$CheckOnly) { [System.Windows.Forms.Application]::DoEvents() }
        Start-Sleep -Milliseconds 100
    }
    $process.WaitForExit()
    $code = $process.ExitCode
    $message = $outputTask.GetAwaiter().GetResult().Trim()
    $null = $errorTask.GetAwaiter().GetResult()
    $process.Dispose()
    if (!$message) { throw 'No result returned' }
    $logDirectory = Join-Path $root 'storage\logs'
    if (Test-Path -LiteralPath $logDirectory) {
        try { Add-Content -LiteralPath (Join-Path $logDirectory 'desktop-sync.log') -Value ("$(Get-Date -Format s) $message") } catch { }
    }
    $icon = if ($code -eq 0) { 64 } else { 48 }
    Show-Result $message $icon
    exit $code
} catch {
    Show-Result 'Sync could not start. Please contact your installer to check the local POS installation.' 48
    exit 1
} finally {
    if ($script:syncWindow -and !$syncWindow.IsDisposed) { $syncWindow.Dispose() }
    if ($locked) { $mutex.ReleaseMutex() }
    $mutex.Dispose()
}
