# Starts the background Transcript App now, without waiting for the next login.
$launcher = Join-Path (Split-Path -Parent $MyInvocation.MyCommand.Path) 'start-hidden.ps1'
Start-Process powershell -WindowStyle Hidden -ArgumentList '-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', "`"$launcher`""
Write-Output "Transcript App starting at http://localhost:5175"
