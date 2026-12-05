#!/usr/bin/env bash
# Borra los contenedores y volúmenes de ESTE proyecto (base de datos e imágenes subidas) y lo levanta limpio.
#   ./scripts/docker-reset.sh            # reinicia el proyecto
#   ./scripts/docker-reset.sh --tunel    # y arranca también el túnel
#   ./scripts/docker-reset.sh --datos    # y carga datos de ejemplo
#   ./scripts/docker-reset.sh --todo     # además limpia TODO Docker (imágenes y caché de cualquier proyecto)
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."

TODO=0
PASAR=()
for arg in "$@"; do
  case "$arg" in
    --todo) TODO=1 ;;
    --tunel|-t|--datos|-d) PASAR+=("$arg") ;;
    *) echo "Opción desconocida: $arg"; exit 1 ;;
  esac
done

read -r -p 'Se borrarán la base de datos y las imágenes subidas del proyecto. Escribe SI para continuar: ' R
[ "$R" = 'SI' ] || exit 1

if [ -f .env.docker ]; then
  docker compose --env-file .env.docker --profile tunnel down -v --remove-orphans --rmi local
else
  docker compose --profile tunnel down -v --remove-orphans --rmi local
fi

if [ "$TODO" = 1 ]; then
  read -r -p 'Se borrará TODO Docker, de cualquier proyecto. Escribe SI: ' R2
  if [ "$R2" = 'SI' ]; then
    docker system prune -a --volumes -f
    docker builder prune -a -f
  fi
fi

exec "$(dirname "${BASH_SOURCE[0]}")/docker-up.sh" "${PASAR[@]}"
