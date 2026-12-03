$ErrorActionPreference = 'Stop'
$path = Join-Path ([Environment]::GetFolderPath('Desktop')) 'ONJECASA.lnk'
if (Test-Path -LiteralPath $path) { throw 'An ONJECASA shortcut already exists. Rename it before installing this shortcut.' }
$shell = New-Object -ComObject WScript.Shell
$shortcut = $shell.CreateShortcut($path)
$shortcut.TargetPath = Join-Path $env:WINDIR 'System32\wscript.exe'
$shortcut.Arguments = '"' + (Join-Path $PSScriptRoot 'Start.vbs') + '"'
$shortcut.WorkingDirectory = Split-Path (Split-Path $PSScriptRoot -Parent) -Parent
$shortcut.Description = 'Start XAMPP and open ONJECASA'
$shortcut.IconLocation = (Join-Path $PSScriptRoot 'onj.ico') + ',0'
$shortcut.Save()
Write-Output "Created desktop shortcut: $path"
