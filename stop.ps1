# Stops the background Transcript App started by start-hidden.ps1 (watchdog, web server, queue worker).
# Start it again with: .\start.ps1   (or log out and back in)

$PidFile = Join-Path $env:TEMP 'transcript-app.pids'
$Port = 5175

if (Test-Path $PidFile) {
    foreach ($id in Get-Content $PidFile) {
        if ($id -and (Get-Process -Id $id -ErrorAction SilentlyContinue)) {
            taskkill /T /F /PID $id | Out-Null
        }
    }
    Remove-Item $PidFile -Force
}

# "artisan serve" runs PHP's built-in server as a child; make sure nothing is left on the port.
Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue |
    ForEach-Object { taskkill /T /F /PID $_.OwningProcess | Out-Null }

Write-Output "Transcript App stopped."
