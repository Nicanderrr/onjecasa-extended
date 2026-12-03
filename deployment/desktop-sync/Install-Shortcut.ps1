$ErrorActionPreference = 'Stop'
$desktop = [Environment]::GetFolderPath('Desktop')
$path = Join-Path $desktop 'Sync.lnk'
if (Test-Path -LiteralPath $path) {
    throw 'A shortcut named Sync already exists. Rename it before installing this shortcut.'
}
$shell = New-Object -ComObject WScript.Shell
$shortcut = $shell.CreateShortcut($path)
$shortcut.TargetPath = Join-Path $env:WINDIR 'System32\wscript.exe'
$shortcut.Arguments = '"' + (Join-Path $PSScriptRoot 'Sync.vbs') + '"'
$shortcut.WorkingDirectory = Split-Path (Split-Path $PSScriptRoot -Parent) -Parent
$shortcut.Description = 'Upload saved ONJECASA POS sales when internet is available'
$shortcut.IconLocation = (Join-Path $env:WINDIR 'System32\shell32.dll') + ',238'
$shortcut.Save()
Write-Output "Created desktop shortcut: $path"
