# Start Docker Compose and import schema into MySQL container (Windows PowerShell)
# Usage: .\start-docker.ps1

$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Definition
Set-Location $scriptDir

Write-Output "Building and starting containers..."
docker-compose up -d --build

Write-Output "Waiting for MySQL to be ready (max ~60s)..."
$max = 30
for ($i = 0; $i -lt $max; $i++) {
    Start-Sleep -Seconds 2
    try {
        $cid = docker-compose ps -q db
        if ($cid) {
            docker exec -i $cid mysql -uroot -prootpass -e "SELECT 1;" > $null 2>&1
            if ($LASTEXITCODE -eq 0) { Write-Output "MySQL ready."; break }
        }
    } catch { }
}

if (-not $cid) { Write-Output "DB container not found; ensure docker-compose started correctly."; exit 1 }

# Copy schema and import
Write-Output "Copying schema.sql into DB container and importing..."
docker cp .\sql\schema.sql $cid:/tmp/schema.sql
docker exec -i $cid bash -c "mysql -uroot -prootpass finanzas_personales < /tmp/schema.sql"

Write-Output "Opening http://localhost:8000 in default browser..."
Start-Process 'http://localhost:8000'
Write-Output "Done."
