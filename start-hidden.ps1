# Transcript App: hidden background launcher and watchdog.
# Started at login by "TranscriptApp.vbs" in the Windows Startup folder; can also be run manually.
# Serves the app at http://localhost:5175 and runs the queue worker that analyses need.
# Every 15 s it restarts whichever of the two has stopped. Stop everything with: .\stop.ps1

$ErrorActionPreference = 'Continue'

$Repo    = Split-Path -Parent $MyInvocation.MyCommand.Path
$Port    = 5175
$Logs    = Join-Path $Repo 'storage\logs'
$PidFile = Join-Path $env:TEMP 'transcript-app.pids'

# Only one supervisor at a time.
$first = $false
$mutex = New-Object System.Threading.Mutex($true, 'Local\TranscriptAppSupervisor', [ref]$first)
if (-not $first) { exit 0 }

Set-Location $Repo

# Serve built assets. A leftover Vite "hot" file would point pages at a dev server that is not running.
$hot = Join-Path $Repo 'public\hot'
$viteUp = Get-NetTCPConnection -LocalPort 5173 -State Listen -ErrorAction SilentlyContinue
if ((Test-Path $hot) -and -not $viteUp) { Remove-Item $hot -Force }

# Rebuild the front end when any source file is newer than the last build.
$manifest = Join-Path $Repo 'public\build\manifest.json'
$newest = Get-ChildItem (Join-Path $Repo 'resources') -Recurse -File | Sort-Object LastWriteTime -Descending | Select-Object -First 1
if (-not (Test-Path $manifest) -or $newest.LastWriteTime -gt (Get-Item $manifest).LastWriteTime) {
    & npm.cmd run build *> (Join-Path $Logs 'build.log')
}

# Apply any new migrations so the app is never ahead of its database.
& php artisan migrate --force *> (Join-Path $Logs 'migrate.log')

function Start-Server {
    Start-Process php -NoNewWindow -PassThru -WorkingDirectory $Repo `
        -ArgumentList 'artisan', 'serve', '--host=127.0.0.1', "--port=$Port", '--no-reload' `
        -RedirectStandardOutput (Join-Path $Logs 'serve.log') -RedirectStandardError (Join-Path $Logs 'serve-error.log')
}

function Start-Worker {
    # --max-time recycles the worker hourly so it picks up code changes; the loop restarts it.
    Start-Process php -NoNewWindow -PassThru -WorkingDirectory $Repo `
        -ArgumentList 'artisan', 'queue:work', '--tries=1', '--timeout=900', '--sleep=2', '--max-time=3600' `
        -RedirectStandardOutput (Join-Path $Logs 'worker.log') -RedirectStandardError (Join-Path $Logs 'worker-error.log')
}

$server = $null
$worker = $null

while ($true) {
    $listening = Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue
    if (-not $listening -and (-not $server -or $server.HasExited)) { $server = Start-Server }
    if (-not $worker -or $worker.HasExited) { $worker = Start-Worker }

    @($PID, $server.Id, $worker.Id) | Where-Object { $_ } | Set-Content -Path $PidFile -Encoding ascii
    Start-Sleep -Seconds 15
}
