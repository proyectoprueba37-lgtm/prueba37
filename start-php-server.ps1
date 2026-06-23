$ErrorActionPreference = 'Stop'

function Get-PhpExecutable {
    $command = Get-Command php -ErrorAction SilentlyContinue
    if ($command) {
        return $command.Source
    }

    $candidates = @(
        'C:\xampp\php\php.exe',
        'C:\laragon\bin\php\php-8.3.0\php.exe',
        'C:\laragon\bin\php\php-8.2.0\php.exe',
        'C:\laragon\bin\php\php-8.1.0\php.exe'
    )

    foreach ($candidate in $candidates) {
        if (Test-Path $candidate) {
            return $candidate
        }
    }

    throw 'No se encontró PHP. Instala PHP, XAMPP o Laragon, o agrega php.exe al PATH.'
}

$php = Get-PhpExecutable
Set-Location $PSScriptRoot
Write-Host "Iniciando servidor PHP en http://127.0.0.1:8000 usando $php"
& $php -S 127.0.0.1:8000 -t .
