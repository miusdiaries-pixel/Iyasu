# Instala y arranca Iyasu con Docker. Se puede ejecutar varias veces sin problema.
# Uso (desde la carpeta del proyecto):  .\scripts\instalar.ps1
$ErrorActionPreference = "Stop"
Set-Location (Split-Path $PSScriptRoot -Parent)

function Ejecutar([string]$comando) {
    Write-Host ">> $comando" -ForegroundColor Cyan
    Invoke-Expression $comando
    if ($LASTEXITCODE -ne 0) { throw "Fallo este comando: $comando" }
}

# 1. Archivo .env con una contrasena aleatoria para la base de datos.
if (-not (Test-Path ".env")) {
    $letras = [char[]]"abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789"
    $clave = -join (1..24 | ForEach-Object { $letras | Get-Random })
    $lineas = (Get-Content ".env.example") -replace '^DB_PASSWORD=.*', "DB_PASSWORD=$clave"
    $utf8 = New-Object System.Text.UTF8Encoding($false)
    [System.IO.File]::WriteAllLines((Join-Path (Get-Location) ".env"), $lineas, $utf8)
    Write-Host "Se creo .env con una contrasena aleatoria para la base de datos." -ForegroundColor Green
}

# 2. Imagen de Docker.
Ejecutar "docker compose build app"

# 3. Primera vez: crear el esqueleto de Laravel (conserva los archivos propios del proyecto).
if (-not (Test-Path "artisan")) {
    Ejecutar 'docker compose run --rm --no-deps app sh -c "composer create-project laravel/laravel /tmp/laravel --prefer-dist --no-interaction && cd /tmp/laravel && rm -rf .env .env.example .gitignore README.md .editorconfig .github database/database.sqlite && cp -a . /var/www/html/ && rm -rf /tmp/laravel"'
}

# 4. Arrancar los servicios.
Ejecutar "docker compose up -d"

# 5. Dependencias y llave de la aplicacion.
if (-not (Test-Path "vendor")) {
    Ejecutar "docker compose exec -T app composer install --no-interaction"
}
if (Select-String -Path ".env" -Pattern '^APP_KEY=$' -Quiet) {
    Ejecutar "docker compose exec -T app php artisan key:generate"
}

# 6. Herramienta de analisis de calidad (Larastan).
if (-not (Select-String -Path "composer.json" -Pattern "larastan" -Quiet)) {
    Ejecutar "docker compose exec -T app composer require --dev larastan/larastan --no-interaction"
}

# 7. Comprobacion final.
Ejecutar "docker compose exec -T app php artisan test"

Write-Host ""
Write-Host "Listo. Abre http://localhost:8080 (aplicacion) y http://localhost:8025 (correos de prueba)." -ForegroundColor Green
