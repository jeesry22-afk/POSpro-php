@echo off
setlocal
set "POSPRO_URL=http://localhost/POS%%20System/index.php"
set "EDGE_X86=%ProgramFiles(x86)%\Microsoft\Edge\Application\msedge.exe"
set "EDGE_X64=%ProgramFiles%\Microsoft\Edge\Application\msedge.exe"

if exist "%EDGE_X86%" (
    start "" "%EDGE_X86%" --app="%POSPRO_URL%" --kiosk-printing --no-first-run
    exit /b 0
)

if exist "%EDGE_X64%" (
    start "" "%EDGE_X64%" --app="%POSPRO_URL%" --kiosk-printing --no-first-run
    exit /b 0
)

start "" msedge.exe --app="%POSPRO_URL%" --kiosk-printing --no-first-run
