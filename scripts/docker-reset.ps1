<#
 Borra los contenedores y volúmenes de ESTE proyecto (base de datos e imágenes subidas) y lo levanta limpio.
   .\scripts\docker-reset.ps1            # reinicia el proyecto
   .\scripts\docker-reset.ps1 -Tunel     # y arranca también el túnel
   .\scripts\docker-reset.ps1 -Todo      # además limpia TODO Docker (imágenes y caché de cualquier proyecto)
#>
param([switch]$Tunel, [switch]$Datos, [switch]$Todo)
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path $PSScriptRoot -Parent)

if ((Read-Host 'Se borrarán la base de datos y las imágenes subidas del proyecto. Escribe SI para continuar') -ne 'SI') { exit 1 }

if (Test-Path .env.docker) {
    docker compose --env-file .env.docker --profile tunnel down -v --remove-orphans --rmi local
} else {
    docker compose --profile tunnel down -v --remove-orphans --rmi local
}

if ($Todo -and (Read-Host 'Se borrará TODO Docker, de cualquier proyecto. Escribe SI') -eq 'SI') {
    docker system prune -a --volumes -f
    docker builder prune -a -f
}

& "$PSScriptRoot\docker-up.ps1" -Tunel:$Tunel -Datos:$Datos
