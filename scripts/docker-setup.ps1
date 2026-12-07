<#
.SYNOPSIS
    One-command start for the RYADA Docker stack (issue #36).

.DESCRIPTION
    Run it from anywhere in the repository:

        powershell -ExecutionPolicy Bypass -File .\scripts\docker-setup.ps1

    The script:
      1. checks that Docker and Docker Compose work and that the engine is running;
      2. creates .env.docker from .env.docker.example only when it does not exist;
      3. fills in random passwords and APP_KEY only where the file still holds the
         example placeholders, so a second run never changes working credentials;
      4. starts the six services and waits until all of them are healthy;
      5. seeds the sports catalog (safe to run again);
      6. prints the URLs and the next commands.

    It never prints the generated passwords or the APP_KEY. They are written only to
    .env.docker, which is git-ignored.

    Works with Windows PowerShell 5.1 and PowerShell 7. No admin rights are needed.
#>

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
Push-Location $root

try {
    # -------------------------------------------------------------------------
    # Helpers
    # -------------------------------------------------------------------------

    function Assert-LastExitCode {
        param([string]$What)

        if ($global:LASTEXITCODE -ne 0) {
            throw "$What failed (exit code $global:LASTEXITCODE). Read the message above, fix the problem and run the script again."
        }
    }

    # Random password from A-Z, a-z and 0-9 only. Letters and digits cannot break the
    # .env file, the MySQL entrypoint or a shell command, so no quoting is needed.
    function New-RandomPassword {
        param([int]$Length = 32)

        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789'
        $bytes = New-Object 'byte[]' $Length
        $random = [System.Security.Cryptography.RandomNumberGenerator]::Create()

        try {
            $random.GetBytes($bytes)
        } finally {
            $random.Dispose()
        }

        $chars = New-Object 'char[]' $Length
        for ($i = 0; $i -lt $Length; $i++) {
            $chars[$i] = $alphabet[$bytes[$i] % $alphabet.Length]
        }

        return (-join $chars)
    }

    # An example value (or an empty one) means "not configured yet".
    function Test-Placeholder {
        param([string]$Value, [string]$Placeholder)

        return ([string]::IsNullOrWhiteSpace($Value) -or $Value -eq $Placeholder)
    }

    function Get-EnvValue {
        param([string[]]$Lines, [string]$Key)

        $prefix = "$Key="
        foreach ($line in $Lines) {
            if ($line.StartsWith($prefix)) {
                return $line.Substring($prefix.Length)
            }
        }

        return ''
    }

    function Set-EnvValue {
        param([string[]]$Lines, [string]$Key, [string]$Value)

        $prefix = "$Key="
        $found = $false
        $result = @(foreach ($line in $Lines) {
            if ($line.StartsWith($prefix)) {
                $found = $true
                "$Key=$Value"
            } else {
                $line
            }
        })

        if (-not $found) {
            $result += "$Key=$Value"
        }

        return $result
    }

    # Write the file with LF endings: the example is committed with LF and the containers
    # read it, so keeping the same endings avoids any doubt.
    function Write-LinesWithLf {
        param([string]$Path, [string[]]$Lines)

        $text = ($Lines -join "`n") + "`n"
        $utf8NoBom = New-Object System.Text.UTF8Encoding($false)
        [System.IO.File]::WriteAllText($Path, $text, $utf8NoBom)
    }

    # -------------------------------------------------------------------------
    # 1. Docker checks: CLI, Compose v2 and a running engine.
    # -------------------------------------------------------------------------

    Write-Host 'Checking Docker...' -ForegroundColor Cyan

    if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
        Write-Host ''
        Write-Host 'Docker was not found on PATH.' -ForegroundColor Red
        Write-Host 'Install Docker Desktop for Windows, start it, then run this script again:'
        Write-Host '  https://www.docker.com/products/docker-desktop/'
        exit 1
    }

    docker --version *> $null
    if ($LASTEXITCODE -ne 0) {
        Write-Host ''
        Write-Host 'The "docker" command does not work.' -ForegroundColor Red
        Write-Host 'Reinstall or repair Docker Desktop, then run this script again.'
        exit 1
    }

    docker compose version *> $null
    if ($LASTEXITCODE -ne 0) {
        Write-Host ''
        Write-Host 'Docker Compose v2 is required (the "docker compose" command).' -ForegroundColor Red
        Write-Host 'Update Docker Desktop to a recent version and run this script again.'
        exit 1
    }

    docker info *> $null
    if ($LASTEXITCODE -ne 0) {
        Write-Host ''
        Write-Host 'Docker is installed, but the Docker engine is not running.' -ForegroundColor Red
        Write-Host 'Start Docker Desktop, wait until it says "Engine running", then run this script again.'
        exit 1
    }

    # -------------------------------------------------------------------------
    # 2. Create .env.docker only when it does not exist.
    # -------------------------------------------------------------------------

    $envPath = Join-Path $root '.env.docker'
    $examplePath = Join-Path $root '.env.docker.example'

    if (-not (Test-Path -LiteralPath $examplePath)) {
        throw ".env.docker.example is missing. Run the script from a full checkout of the repository."
    }

    if (-not (Test-Path -LiteralPath $envPath)) {
        Copy-Item -LiteralPath $examplePath -Destination $envPath
        Write-Host '.env.docker created from .env.docker.example.'
    } else {
        Write-Host '.env.docker already exists: keeping it, so existing credentials and data stay valid.'
    }

    $lines = @(Get-Content -LiteralPath $envPath)
    $changed = $false

    # -------------------------------------------------------------------------
    # 3. Fill in secrets, but only where the file still has a placeholder.
    #
    # DB_PASSWORD and MYSQL_PASSWORD must always be the SAME value: MySQL creates the
    # user with MYSQL_PASSWORD on the first start of the data volume, the application
    # logs in with DB_PASSWORD. Changing them after the volume exists breaks the app,
    # so an existing value is never replaced.
    # -------------------------------------------------------------------------

    $dbPassword = Get-EnvValue -Lines $lines -Key 'DB_PASSWORD'
    $mysqlPassword = Get-EnvValue -Lines $lines -Key 'MYSQL_PASSWORD'

    $dbIsPlaceholder = Test-Placeholder -Value $dbPassword -Placeholder 'fake-app-password'
    $mysqlIsPlaceholder = Test-Placeholder -Value $mysqlPassword -Placeholder 'fake-app-password'

    if ($dbIsPlaceholder -and $mysqlIsPlaceholder) {
        $newPassword = New-RandomPassword
        $lines = @(Set-EnvValue -Lines $lines -Key 'DB_PASSWORD' -Value $newPassword)
        $lines = @(Set-EnvValue -Lines $lines -Key 'MYSQL_PASSWORD' -Value $newPassword)
        $changed = $true
        Write-Host 'Generated a random MySQL application password (written to .env.docker, not printed).'
    } elseif ($dbIsPlaceholder) {
        $lines = @(Set-EnvValue -Lines $lines -Key 'DB_PASSWORD' -Value $mysqlPassword)
        $changed = $true
        Write-Host 'Synced DB_PASSWORD with the MYSQL_PASSWORD already in .env.docker.'
    } elseif ($mysqlIsPlaceholder) {
        $lines = @(Set-EnvValue -Lines $lines -Key 'MYSQL_PASSWORD' -Value $dbPassword)
        $changed = $true
        Write-Host 'Synced MYSQL_PASSWORD with the DB_PASSWORD already in .env.docker.'
    } elseif ($dbPassword -ne $mysqlPassword) {
        Write-Warning 'DB_PASSWORD and MYSQL_PASSWORD differ in .env.docker. They must match or the app cannot log in. Fix the file and run the script again.'
    }

    $rootPassword = Get-EnvValue -Lines $lines -Key 'MYSQL_ROOT_PASSWORD'
    if (Test-Placeholder -Value $rootPassword -Placeholder 'fake-root-password') {
        $lines = @(Set-EnvValue -Lines $lines -Key 'MYSQL_ROOT_PASSWORD' -Value (New-RandomPassword))
        $changed = $true
        Write-Host 'Generated a random MySQL root password (written to .env.docker, not printed).'
    }

    $appKey = Get-EnvValue -Lines $lines -Key 'APP_KEY'
    if ([string]::IsNullOrWhiteSpace($appKey)) {
        Write-Host 'Generating APP_KEY inside the app image. The first run also builds the image, which can take a while...' -ForegroundColor Cyan

        docker compose build app
        Assert-LastExitCode -What 'docker compose build app'

        # --show prints "base64:..." and does not modify any file. The output is captured
        # here and written to .env.docker; it is deliberately never printed.
        $keyOutput = docker compose run --rm --no-deps app php artisan key:generate --show
        Assert-LastExitCode -What 'docker compose run --rm --no-deps app php artisan key:generate --show'

        $appKey = ($keyOutput | Where-Object { $_ -match '^base64:' } | Select-Object -Last 1)
        if ([string]::IsNullOrWhiteSpace($appKey)) {
            throw 'The app container did not return an APP_KEY. Read the output above and try again.'
        }

        $lines = @(Set-EnvValue -Lines $lines -Key 'APP_KEY' -Value $appKey.Trim())
        $changed = $true
        Write-Host 'APP_KEY generated and written to .env.docker (not printed).'
    }

    if ($changed) {
        Write-LinesWithLf -Path $envPath -Lines $lines
        Write-Host '.env.docker updated.'
    } else {
        Write-Host 'All required values are already set; .env.docker was left untouched.'
    }

    # -------------------------------------------------------------------------
    # 4. Start the stack and wait until every service is healthy.
    # -------------------------------------------------------------------------

    Write-Host ''
    Write-Host 'Starting the stack. On a slow machine the first start can take 5 to 15 minutes:' -ForegroundColor Cyan
    Write-Host 'Docker builds the image, MySQL initialises its data directory and the app runs every migration.'
    Write-Host 'Later starts are much faster. The first run is waited for up to 30 minutes.'
    Write-Host 'Waiting until every service reports healthy...'

    # 30 minutes: on this machine the first migration run alone took about 10 minutes, and
    # MySQL initialises its data directory before that. A later start is healthy in
    # seconds and never needs the whole timeout.
    docker compose up -d --wait --wait-timeout 1800
    Assert-LastExitCode -What 'docker compose up -d --wait --wait-timeout 1800'

    # -------------------------------------------------------------------------
    # 5. Seed the sports catalog. The seeder is idempotent, so this is safe to repeat.
    # -------------------------------------------------------------------------

    Write-Host 'Seeding the sports catalog (safe to run twice)...' -ForegroundColor Cyan

    # Only SportSeeder is run: it uses updateOrCreate, so it is idempotent. The default
    # DatabaseSeeder also creates a demo user with a fixed email, which fails on a second
    # run and would make this script non-idempotent.
    docker compose exec -T app php artisan db:seed --class=SportSeeder --force
    Assert-LastExitCode -What 'docker compose exec -T app php artisan db:seed --class=SportSeeder --force'

    # -------------------------------------------------------------------------
    # 6. Print the URLs and the next commands.
    # -------------------------------------------------------------------------

    $appPort = $env:APP_PORT
    if ([string]::IsNullOrWhiteSpace($appPort)) {
        $appPort = '8080'
    }

    $dbPort = $env:DB_FORWARD_PORT
    if ([string]::IsNullOrWhiteSpace($dbPort)) {
        $dbPort = '3307'
    }

    $baseUrl = "http://localhost:$appPort"

    Write-Host ''
    Write-Host 'The stack is up.' -ForegroundColor Green
    Write-Host ''
    Write-Host "  Application health : $baseUrl/up"
    Write-Host "  Admin panel        : $baseUrl/admin/login"
    Write-Host "  API base           : $baseUrl/api/v1"
    Write-Host "  MySQL on the host  : 127.0.0.1:$dbPort"
    Write-Host '  Redis              : not published, only reachable inside the Docker network'
    Write-Host ''
    Write-Host 'Next steps:' -ForegroundColor Cyan
    Write-Host '  Create the super-admin : docker compose exec app php artisan admin:create'
    Write-Host '  Follow the logs        : docker compose logs -f app'
    Write-Host '  Start the stack again  : docker compose up -d'
    Write-Host '  Stop the stack         : docker compose down'
    Write-Host ''
    Write-Host "WARNING: 'docker compose down -v' also deletes the database and Redis volumes." -ForegroundColor Yellow
    Write-Host "Use plain 'docker compose down' to keep your data." -ForegroundColor Yellow
} finally {
    Pop-Location
}
