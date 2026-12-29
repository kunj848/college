; N.D. Nakum Campus Admin — Inno Setup 6 Installer Script
; Produces: desktop-app/dist/NakumCampusAdmin-Setup.exe

#define MyAppName "N.D. Nakum Campus Admin"
#define MyAppVersion "1.0.0"
#define MyAppPublisher "N. D. Nakum Nursing & B.C.A. College"
#define MyAppExeName "NakumCampusAdmin.exe"
#define PublishDir "..\dist\publish"

[Setup]
AppId={{8F6C4B2A-9D1E-4A73-B5C2-E19D7A3C0F42}
AppName={#MyAppName}
AppVersion={#MyAppVersion}
AppVerName={#MyAppName} v{#MyAppVersion}
AppPublisher={#MyAppPublisher}
DefaultDirName={localappdata}\Programs\NDNakumCampusAdmin
DefaultGroupName={#MyAppName}
DisableProgramGroupPage=yes
PrivilegesRequired=lowest
PrivilegesRequiredOverridesAllowed=dialog
OutputDir=..\dist
OutputBaseFilename=NakumCampusAdmin-Setup
SetupIconFile=..\NakumCampusAdmin\Assets\app.ico
UninstallDisplayIcon={app}\{#MyAppExeName}
Compression=lzma2/max
SolidCompression=yes
WizardStyle=modern
ArchitecturesAllowed=x64compatible
ArchitecturesInstallIn64BitMode=x64compatible
CloseApplications=yes
RestartApplications=no

[Languages]
Name: "english"; MessagesFile: "compiler:Default.isl"

[Tasks]
Name: "desktopicon"; Description: "{cm:CreateDesktopIcon}"; GroupDescription: "{cm:AdditionalIcons}"; Flags: unchecked

[Files]
; Bundle full published output (executable, DLLs, WebView2Loader.dll, assets)
Source: "{#PublishDir}\*"; DestDir: "{app}"; Excludes: "Configuration\appsettings.Production.json"; Flags: ignoreversion recursesubdirs createallsubdirs
; Preserve administrator-edited production configuration during upgrades
Source: "{#PublishDir}\Configuration\appsettings.Production.json"; DestDir: "{app}\Configuration"; Flags: onlyifdoesntexist uninsneveruninstall

[Icons]
Name: "{group}\{#MyAppName}"; Filename: "{app}\{#MyAppExeName}"; WorkingDir: "{app}"
Name: "{group}\Uninstall {#MyAppName}"; Filename: "{uninstallexe}"
Name: "{autodesktop}\{#MyAppName}"; Filename: "{app}\{#MyAppExeName}"; WorkingDir: "{app}"; Tasks: desktopicon

[Run]
Filename: "{app}\{#MyAppExeName}"; Description: "{cm:LaunchProgram,{#StringChange(MyAppName, '&', '&&')}}"; Flags: nowait postinstall skipifsilent

[Code]
function IsWebView2Installed(): Boolean;
var
  Ver: String;
begin
  Result := False;
  if RegQueryStringValue(HKLM64, 'SOFTWARE\WOW6432Node\Microsoft\EdgeUpdate\Clients\{F3017226-FE2A-4295-8BDF-00C3A9A7E4C5}', 'pv', Ver) and (Ver <> '') and (Ver <> '0.0.0.0') then
  begin
    Result := True;
    exit;
  end;
  if RegQueryStringValue(HKLM32, 'SOFTWARE\Microsoft\EdgeUpdate\Clients\{F3017226-FE2A-4295-8BDF-00C3A9A7E4C5}', 'pv', Ver) and (Ver <> '') and (Ver <> '0.0.0.0') then
  begin
    Result := True;
    exit;
  end;
  if RegQueryStringValue(HKCU, 'SOFTWARE\Microsoft\EdgeUpdate\Clients\{F3017226-FE2A-4295-8BDF-00C3A9A7E4C5}', 'pv', Ver) and (Ver <> '') and (Ver <> '0.0.0.0') then
  begin
    Result := True;
    exit;
  end;
end;

function InitializeSetup(): Boolean;
var
  OfflineRuntime: String;
  ResultCode: Integer;
begin
  Result := True;
  if not IsWebView2Installed() then
  begin
    OfflineRuntime := ExpandConstant('{src}\Prerequisites\MicrosoftEdgeWebView2RuntimeInstallerX64.exe');
    if FileExists(OfflineRuntime) then
    begin
      if MsgBox('Microsoft Edge WebView2 Runtime is required. Install it now?', mbConfirmation, MB_YESNO) = IDYES then
      begin
        if not Exec(OfflineRuntime, '/silent /install', '', SW_SHOW, ewWaitUntilTerminated, ResultCode) or (ResultCode <> 0) then
        begin
          MsgBox('WebView2 Runtime installation did not complete cleanly. You can install it later from Microsoft''s official WebView2 page.', mbInformation, MB_OK);
        end;
      end;
    end
    else
    begin
      if MsgBox('Microsoft Edge WebView2 Runtime was not detected on this computer.' + #13#10 + #13#10 +
                'The application requires the free Microsoft Edge Evergreen WebView2 Runtime.' + #13#10 +
                'Do you want to continue installing the app now?', mbConfirmation, MB_YESNO) = IDNO then
      begin
        Result := False;
      end;
    end;
  end;
end;
