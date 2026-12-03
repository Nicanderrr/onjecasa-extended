param([string]$InputFile)
. "C:\xampp\htdocs\ONJECASA\deployment\windows-installer\Runtime.ps1"
if (Test-Path -LiteralPath (Join-Path $DataRoot 'configured')) {
    if ($InputFile) { throw 'Setup is already complete.' }
    $null = (New-Object -ComObject WScript.Shell).Popup('Setup is already complete. Open ONJECASA to sign in.',0,'ONJECASA Setup',64)
    exit 0
}
$mutex = New-Object Threading.Mutex($false, 'Local\ONJECASA-Install-Setup')
$locked = $false
try {
    try { $locked = $mutex.WaitOne(0) } catch [Threading.AbandonedMutexException] { $locked = $true }
    if (!$locked) { throw 'ONJECASA Setup is already open.' }
    if ($InputFile) {
        Initialize-Database
        Invoke-Php (Join-Path $PSScriptRoot 'configure.php') ([IO.File]::ReadAllText($InputFile))
        exit 0
    }
    Add-Type -AssemblyName System.Windows.Forms
    Add-Type -AssemblyName System.Drawing
    [Windows.Forms.Application]::EnableVisualStyles()
    $form = New-Object Windows.Forms.Form
    $form.Text = 'ONJECASA - First-time setup'
    $form.ClientSize = New-Object Drawing.Size(590, 660)
    $form.StartPosition = 'CenterScreen'
    $form.FormBorderStyle = 'FixedDialog'
    $form.MaximizeBox = $false
    $form.Font = New-Object Drawing.Font('Segoe UI',10)
    $fields = @{}
    $rows = @(@('shop','Shop name','ONJECASA'),@('branch','Branch code (must match the hosted shop)','MAIN'),@('name','Administrator name',''),@('email','Administrator email',''),@('password','Password (at least 12 characters)',''),@('confirm','Confirm password',''),@('remote','Hosted website address','https://onjecasasupermarket.com'),@('token','Sync token (optional; configure before syncing)',''))
    $y = 15
    foreach ($row in $rows) {
        $label = New-Object Windows.Forms.Label; $label.Text = $row[1]; $label.SetBounds(24,$y,540,23)
        $field = New-Object Windows.Forms.TextBox; $field.Text = $row[2]; $field.SetBounds(24,($y+24),540,28)
        if ($row[0] -in @('password','confirm','token')) { $field.UseSystemPasswordChar = $true }
        $fields[$row[0]] = $field; $form.Controls.AddRange(@($label,$field)); $y += 65
    }
    $status = New-Object Windows.Forms.Label; $status.SetBounds(24,540,540,54)
    $status.Text = 'Creates a clean local shop. Import products through the admin area after setup.'
    $button = New-Object Windows.Forms.Button; $button.Text = 'Finish setup'; $button.SetBounds(404,605,160,35)
    $button.Add_Click({
        if ($fields.password.Text.Length -lt 12 -or $fields.password.Text -ne $fields.confirm.Text) { $status.Text = 'Enter matching passwords of at least 12 characters.'; return }
        $button.Enabled = $false; $form.ControlBox = $false
        foreach ($field in $fields.Values) { $field.Enabled = $false }
        try {
            $status.Text = 'Preparing the local database. Please wait...'; [Windows.Forms.Application]::DoEvents()
            Initialize-Database
            $values = @{}; foreach ($key in $fields.Keys) { $values[$key] = $fields[$key].Text }
            $status.Text = Invoke-Php (Join-Path $PSScriptRoot 'configure.php') ($values | ConvertTo-Json -Compress)
            $null = [Windows.Forms.MessageBox]::Show($status.Text,'ONJECASA Setup')
            $form.Close()
        } catch {
            $status.Text = $_.Exception.Message
            $button.Enabled = $true; $form.ControlBox = $true
            foreach ($field in $fields.Values) { $field.Enabled = $true }
        }
    })
    $form.Controls.AddRange(@($status,$button))
    $form.Show(); [Windows.Forms.Application]::DoEvents(); $bitmap = New-Object Drawing.Bitmap($form.Width,$form.Height); $form.DrawToBitmap($bitmap,(New-Object Drawing.Rectangle(0,0,$form.Width,$form.Height))); $bitmap.Save("C:\xampp\htdocs\ONJECASA\outputs\installer-tools\setup-preview.png"); $bitmap.Dispose(); $form.Close(); $form.Dispose()
} finally { if ($locked) { $mutex.ReleaseMutex() }; $mutex.Dispose() }

