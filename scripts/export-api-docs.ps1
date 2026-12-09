$root = Split-Path -Parent $PSScriptRoot
Push-Location $root

try {
    $scribeOutput = @(& php artisan scribe:generate 2>&1 | ForEach-Object { "$_" })
    $scribeExitCode = $LASTEXITCODE
    $scribeOutput | ForEach-Object { Write-Output $_ }

    if ($scribeExitCode -ne 0) {
        throw "Scribe generation failed with exit code $scribeExitCode."
    }

    if (($scribeOutput -join [Environment]::NewLine) -match 'WARN') {
        throw 'Scribe generation reported a warning.'
    }

    $sourceDirectory = Join-Path $root 'storage\app\private\scribe'
    $destinationDirectory = Join-Path $root 'docs\api'
    $exports = @(
        @{
            Source = Join-Path $sourceDirectory 'openapi.yaml'
            Destination = Join-Path $destinationDirectory 'openapi.yaml'
        },
        @{
            Source = Join-Path $sourceDirectory 'collection.json'
            Destination = Join-Path $destinationDirectory 'postman-collection.json'
        }
    )

    New-Item -Path $destinationDirectory -ItemType Directory -Force | Out-Null
    $utf8WithoutBom = New-Object System.Text.UTF8Encoding($false)

    foreach ($export in $exports) {
        if (-not (Test-Path -LiteralPath $export.Source -PathType Leaf)) {
            throw "Expected Scribe output was not found: $($export.Source)"
        }

        $content = [System.IO.File]::ReadAllText($export.Source)
        [System.IO.File]::WriteAllText($export.Destination, $content, $utf8WithoutBom)
        Write-Output $export.Destination
    }
}
finally {
    Pop-Location
}
