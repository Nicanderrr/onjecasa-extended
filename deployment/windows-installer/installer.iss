#ifndef Payload
  #error Payload must point to the clean staging directory
#endif
[Setup]
AppId={{B8D94038-E749-4A26-BC20-96AF908DE472}
AppName=ONJECASA
AppVersion=1.0.0
AppPublisher=ONJECASA
DefaultDirName={localappdata}\ONJECASA
DefaultGroupName=ONJECASA
PrivilegesRequired=lowest
ArchitecturesAllowed=x64compatible
ArchitecturesInstallIn64BitMode=x64compatible
MinVersion=10.0
OutputBaseFilename=ONJECASA-Setup
Compression=lzma2/fast
SolidCompression=yes
SetupIconFile={#Payload}\onj.ico
UninstallDisplayIcon={app}\onj.ico
WizardStyle=modern
CloseApplications=no
RestartApplications=no
DisableProgramGroupPage=yes
InfoBeforeFile={#Payload}\QUICK-START.txt

[Tasks]
Name: desktop; Description: "Create ONJECASA and Sync desktop shortcuts"; Flags: checkedonce

[Files]
Source: "{#Payload}\*"; DestDir: "{app}"; Flags: ignoreversion recursesubdirs createallsubdirs; Excludes: "app\storage\*,app\bootstrap\cache\*"

[Dirs]
Name: "{app}\data"; Flags: uninsneveruninstall
Name: "{app}\app\bootstrap\cache"; Flags: uninsneveruninstall
Name: "{app}\app\storage\logs"; Flags: uninsneveruninstall
Name: "{app}\app\storage\app\public"; Flags: uninsneveruninstall
Name: "{app}\app\storage\framework\cache\data"; Flags: uninsneveruninstall
Name: "{app}\app\storage\framework\sessions"; Flags: uninsneveruninstall
Name: "{app}\app\storage\framework\views"; Flags: uninsneveruninstall

[Icons]
Name: "{autodesktop}\ONJECASA"; Filename: "{sys}\wscript.exe"; Parameters: """{app}\Launch.vbs"" Start"; IconFilename: "{app}\onj.ico"; Tasks: desktop
Name: "{autodesktop}\Sync"; Filename: "{sys}\wscript.exe"; Parameters: """{app}\Launch.vbs"" Sync"; IconFilename: "{app}\onj.ico"; Tasks: desktop
Name: "{group}\ONJECASA"; Filename: "{sys}\wscript.exe"; Parameters: """{app}\Launch.vbs"" Start"; IconFilename: "{app}\onj.ico"
Name: "{group}\Sync"; Filename: "{sys}\wscript.exe"; Parameters: """{app}\Launch.vbs"" Sync"; IconFilename: "{app}\onj.ico"
Name: "{group}\First-time setup"; Filename: "{sys}\wscript.exe"; Parameters: """{app}\Launch.vbs"" Setup"; IconFilename: "{app}\onj.ico"
Name: "{group}\Stop ONJECASA"; Filename: "{sys}\wscript.exe"; Parameters: """{app}\Launch.vbs"" Stop"; IconFilename: "{app}\onj.ico"

[Run]
Filename: "{sys}\wscript.exe"; Parameters: """{app}\Launch.vbs"" Start"; Description: "Set up and open ONJECASA"; Flags: postinstall nowait skipifsilent

[Code]
function PrepareToInstall(var NeedsRestart: Boolean): String;
var ExitCode: Integer;
begin
  Result := '';
  if FileExists(ExpandConstant('{app}\Busy.ps1')) then begin
    if not Exec(ExpandConstant('{sys}\WindowsPowerShell\v1.0\powershell.exe'),
      '-NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{app}\Busy.ps1') + '"', '', SW_HIDE, ewWaitUntilTerminated, ExitCode) or (ExitCode <> 0) then
      Result := 'ONJECASA is running. Finish your sales and use Stop ONJECASA from the Start menu, then retry. Your data will be kept.';
  end;
end;

function InitializeUninstall(): Boolean;
var ExitCode: Integer;
begin
  Result := True;
  if FileExists(ExpandConstant('{app}\Busy.ps1')) then begin
    Result := Exec(ExpandConstant('{sys}\WindowsPowerShell\v1.0\powershell.exe'),
      '-NoProfile -ExecutionPolicy Bypass -File "' + ExpandConstant('{app}\Busy.ps1') + '"', '', SW_HIDE, ewWaitUntilTerminated, ExitCode) and (ExitCode = 0);
    if not Result then MsgBox('Use Stop ONJECASA from the Start menu before uninstalling. Your database and uploaded files will be kept.', mbInformation, MB_OK);
  end;
end;
