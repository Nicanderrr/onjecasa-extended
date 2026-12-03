Option Explicit
Dim shell, files, script, action
Set shell = CreateObject("WScript.Shell")
Set files = CreateObject("Scripting.FileSystemObject")
action = "Start"
If WScript.Arguments.Count > 0 Then action = WScript.Arguments(0)
If action <> "Start" And action <> "Setup" And action <> "Sync" And action <> "Stop" Then WScript.Quit 1
script = files.BuildPath(files.GetParentFolderName(WScript.ScriptFullName), action & ".ps1")
shell.Run "powershell.exe -NoProfile -NonInteractive -ExecutionPolicy Bypass -WindowStyle Hidden -File """ & script & """", 0, False
