<#
 Levanta la aplicación con Docker.
   .\scripts\docker-up.ps1                 # local: http://localhost:8080
   .\scripts\docker-up.ps1 -Tunel          # local + URL pública temporal de Cloudflare
   .\scripts\docker-up.ps1 -Datos          # además, carga datos de ejemplo
 La primera vez crea .env.docker con APP_KEY y contraseñas aleatorias.
#>
param([switch]$Tunel, [switch]$Datos)
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path $PSScriptRoot -Parent)

function New-Secret([int]$Length = 24) {
    $chars = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'.ToCharArray()
    $bytes = New-Object byte[] $Length
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    -join ($bytes | ForEach-Object { $chars[$_ % $chars.Length] })
}

function Set-EnvValue([string]$Text, [string]$Key, [string]$Value) {
    [regex]::Replace($Text, "(?m)^$Key=.*$", "$Key=$Value")
}

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    Write-Host 'Docker no está instalado o no está en el PATH. Abre Docker Desktop y vuelve a probar.' -ForegroundColor Red
    exit 1
}

$creado = $false
if (-not (Test-Path .env.docker)) {
    $key = New-Object byte[] 32
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($key)
    $adminPass = New-Secret 16
    $text = [IO.File]::ReadAllText((Resolve-Path .env.docker.example))
    $text = Set-EnvValue $text 'APP_KEY' ('base64:' + [Convert]::ToBase64String($key))
    $text = Set-EnvValue $text 'DB_PASSWORD' (New-Secret)
    $text = Set-EnvValue $text 'DB_ROOT_PASSWORD' (New-Secret)
    $text = Set-EnvValue $text 'ADMIN_EMAIL' 'admin@tasha.local'
    $text = Set-EnvValue $text 'ADMIN_PASSWORD' $adminPass
    # UTF-8 sin BOM: con BOM Docker no lee bien la primera variable.
    [IO.File]::WriteAllText((Join-Path (Get-Location) '.env.docker'), $text, (New-Object Text.UTF8Encoding($false)))
    $creado = $true
    Write-Host 'Creado .env.docker con claves aleatorias.' -ForegroundColor Green
}

$compose = @('compose', '--env-file', '.env.docker')
if ($Tunel) { $compose += @('--profile', 'tunnel') }

& docker @compose up -d --build --wait --wait-timeout 300
if ($LASTEXITCODE -ne 0) { Write-Host 'No arrancó. Mira: docker compose --env-file .env.docker logs app' -ForegroundColor Red; exit 1 }

& docker @compose exec app php artisan db:seed --class=AdminSeeder --force
if ($Datos) { & docker @compose exec app php artisan db:seed --class=DemoDataSeeder --force }

Write-Host ''
Write-Host 'Listo: http://localhost:8080' -ForegroundColor Green
$lineas = Get-Content .env.docker
$mail = ($lineas | Where-Object { $_ -like 'ADMIN_EMAIL=*' }) -replace '^ADMIN_EMAIL=', ''
if ($creado -and $mail) {
    $pass = ($lineas | Where-Object { $_ -like 'ADMIN_PASSWORD=*' }) -replace '^ADMIN_PASSWORD=', ''
    Write-Host "Administrador: $mail  /  $pass  (queda guardado en .env.docker)"
}

if ($Tunel) {
    Write-Host 'Buscando la URL pública...'
    $url = $null
    for ($i = 0; $i -lt 20 -and -not $url; $i++) {
        Start-Sleep -Seconds 2
        $logs = (& docker @compose logs cloudflared --no-color 2>&1) -join "`n"
        if ($logs -match 'https://[a-z0-9-]+\.trycloudflare\.com') { $url = $Matches[0] }
    }
    if ($url) { Write-Host "URL pública (temporal y sin protección): $url" -ForegroundColor Yellow }
    else { Write-Host 'No apareció la URL. Mira: docker compose --env-file .env.docker logs cloudflared' -ForegroundColor Red }
}
