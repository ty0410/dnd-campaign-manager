#!/usr/bin/env bash
# Levanta la aplicación con Docker en Linux (equivalente a docker-up.ps1).
#   ./scripts/docker-up.sh            # local: http://localhost:8080
#   ./scripts/docker-up.sh --tunel    # local + URL pública temporal de Cloudflare
#   ./scripts/docker-up.sh --datos    # además, carga datos de ejemplo
# La primera vez crea .env.docker con APP_KEY y contraseñas aleatorias.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."

TUNEL=0
DATOS=0
for arg in "$@"; do
  case "$arg" in
    --tunel|-t) TUNEL=1 ;;
    --datos|-d) DATOS=1 ;;
    -h|--help) sed -n '2,6p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
    *) echo "Opción desconocida: $arg (usa --tunel o --datos)"; exit 1 ;;
  esac
done

rojo()  { printf '\033[31m%s\033[0m\n' "$*"; }
verde() { printf '\033[32m%s\033[0m\n' "$*"; }
ambar() { printf '\033[33m%s\033[0m\n' "$*"; }

if ! command -v docker >/dev/null 2>&1; then
  rojo 'Docker no está instalado. Instala Docker Engine y el plugin de Compose (mira el README).'
  exit 1
fi
if ! docker info >/dev/null 2>&1; then
  rojo 'Docker no responde. Comprueba que el servicio está activo (sudo systemctl start docker)'
  rojo 'y que tu usuario está en el grupo docker (sudo usermod -aG docker $USER y vuelve a iniciar sesión).'
  exit 1
fi

secreto() { # $1 = longitud
  LC_ALL=C tr -dc 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789' </dev/urandom | head -c "${1:-24}"
}
poner() { # $1 = clave, $2 = valor
  sed -i "s|^$1=.*|$1=$2|" .env.docker
}

CREADO=0
if [ ! -f .env.docker ]; then
  cp .env.docker.example .env.docker
  poner APP_KEY "base64:$(head -c 32 /dev/urandom | base64 | tr -d '\n')"
  poner DB_PASSWORD "$(secreto 24)"
  poner DB_ROOT_PASSWORD "$(secreto 24)"
  poner ADMIN_EMAIL 'admin@tasha.local'
  poner ADMIN_PASSWORD "$(secreto 16)"
  CREADO=1
  verde 'Creado .env.docker con claves aleatorias.'
fi

COMPOSE=(docker compose --env-file .env.docker)
[ "$TUNEL" = 1 ] && COMPOSE+=(--profile tunnel)

if ! "${COMPOSE[@]}" up -d --build --wait --wait-timeout 300; then
  rojo 'No arrancó. Mira: docker compose --env-file .env.docker logs app'
  exit 1
fi

"${COMPOSE[@]}" exec app php artisan db:seed --class=AdminSeeder --force
if [ "$DATOS" = 1 ]; then
  "${COMPOSE[@]}" exec app php artisan db:seed --class=DemoDataSeeder --force
fi

echo
verde 'Listo: http://localhost:8080'
if [ "$CREADO" = 1 ]; then
  MAIL=$(grep '^ADMIN_EMAIL=' .env.docker | cut -d= -f2-)
  PASS=$(grep '^ADMIN_PASSWORD=' .env.docker | cut -d= -f2-)
  [ -n "$MAIL" ] && echo "Administrador: $MAIL  /  $PASS  (queda guardado en .env.docker)"
fi

if [ "$TUNEL" = 1 ]; then
  echo 'Buscando la URL pública...'
  URL=''
  for _ in $(seq 1 20); do
    sleep 2
    URL=$("${COMPOSE[@]}" logs cloudflared --no-color 2>&1 | grep -o 'https://[a-z0-9-]*\.trycloudflare\.com' | head -n1 || true)
    [ -n "$URL" ] && break
  done
  if [ -n "$URL" ]; then
    ambar "URL pública (temporal y sin protección): $URL"
  else
    rojo 'No apareció la URL. Mira: docker compose --env-file .env.docker logs cloudflared'
  fi
fi
