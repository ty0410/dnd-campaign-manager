# Gestor de Tasha para todo

Aplicación web para gestionar campañas y personajes de **Dungeons &
Dragons 5.ª edición**.

[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![Vue](https://img.shields.io/badge/Vue.js-3-4FC08D?logo=vuedotjs&logoColor=white)](https://vuejs.org/)
[![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)](https://www.docker.com/)

**Nombre público:** Gestor de Tasha para todo\
**Nombre técnico:** `dnd-campaign-manager`\
**Repositorio:** <https://github.com/ty0410/dnd-campaign-manager>

Proyecto final del ciclo de Desarrollo de Aplicaciones Web (DAW).

------------------------------------------------------------------------

## Índice

-   [Introducción](#introducción)
-   [Objetivos](#objetivos)
-   [Tecnologías](#tecnologías)
-   [Arquitectura](#arquitectura)
-   [Funcionalidades](#funcionalidades)
-   [Interfaz y rutas](#interfaz-y-rutas)
-   [API REST](#api-rest)
-   [Modelo de datos](#modelo-de-datos)
-   [Seguridad y permisos](#seguridad-y-permisos)
-   [Instalación en local](#instalación-en-local)
-   [Ejecución con Docker](#ejecución-con-docker)
-   [Publicación temporal con Cloudflare
    Tunnel](#publicación-temporal-con-cloudflare-tunnel)
-   [Pruebas](#pruebas)
-   [Estructura del proyecto](#estructura-del-proyecto)
-   [Aviso legal](#aviso-legal)

## Introducción

Gestor de Tasha para todo centraliza la información habitual de una
partida de D&D: campañas, fichas de personajes, personajes no jugadores,
localizaciones, sesiones y encuentros. La aplicación consulta además
**D&D 5e API** (`dnd5eapi.co`) para ofrecer datos del juego ---como
razas, subrazas, trasfondos, clases, conjuros, equipo y monstruos--- sin
tener que introducirlos manualmente.

La aplicación se desarrolla como una SPA (Single Page Application): Vue
gestiona la interfaz y Laravel proporciona una API REST, la
autenticación, las reglas de negocio y el acceso a la base de datos.

## Objetivos

-   Reunir en una aplicación la gestión de campañas y personajes.
-   Facilitar la creación de fichas y el cálculo de sus valores
    derivados.
-   Dar soporte a personajes multiclase.
-   Proporcionar herramientas para la preparación de sesiones y
    encuentros.
-   Separar la interfaz cliente y la lógica del servidor mediante una
    API REST.
-   Facilitar un entorno reproducible de ejecución mediante Docker
    Compose.

## Tecnologías

  -----------------------------------------------------------------------
  Tecnología                          Uso
  ----------------------------------- -----------------------------------
  PHP 8.5                             Lenguaje del servidor en el entorno
                                      de desarrollo

  Laravel 13                          Backend, API REST, validación y
                                      lógica de negocio

  Vue.js 3                            Interfaz de usuario SPA

  JavaScript                          Lógica del cliente

  Vite y npm                          Dependencias y compilación del
                                      frontend

  Axios                               Comunicación HTTP con la API

  Vue Router                          Navegación y protección de rutas
                                      cliente

  Laravel Sanctum                     Autenticación mediante tokens

  MySQL / MariaDB                     Base de datos relacional

  D&D 5e API                          Catálogo externo del juego

  Docker y Docker Compose             Contenedorización y ejecución de
                                      servicios

  Cloudflare Tunnel                   Acceso público temporal sin abrir
                                      puertos del router

  Git y GitHub                        Control de versiones
  -----------------------------------------------------------------------

Las versiones exactas de las dependencias se encuentran en
`composer.lock` y `package-lock.json`.

## Arquitectura

1.  **Frontend Vue:** muestra pantallas, formularios y fichas. Vue
    Router decide qué vista cargar.
2.  **Cliente HTTP:** Axios centraliza las peticiones y adjunta el token
    Bearer cuando la ruta requiere autenticación.
3.  **Backend Laravel:** recibe las peticiones `/api/...`, valida los
    datos, comprueba permisos y responde en JSON.
4.  **Persistencia:** Eloquent gestiona las entidades y relaciones
    almacenadas en MySQL/MariaDB.
5.  **Servicios de dominio:** `CharacterSheetCalculator` calcula valores
    de ficha; `AbilityScoreValidator` valida los métodos de puntuación;
    `DndApiService` consulta el catálogo externo.
6.  **Despliegue:** Docker Compose coordina la aplicación y los
    servicios necesarios, incluida la base de datos según la
    configuración del entorno.

## Funcionalidades

### Cuentas y perfil

-   Registro con nombre, nombre de usuario público, correo único y
    contraseña; inicio y cierre de sesión con tokens de Laravel Sanctum.
-   Recuperación de contraseña («¿Olvidaste tu contraseña?»): enlace por
    correo con token de un solo uso y caducidad; la respuesta no revela si
    el correo existe. Al restablecerla se cierran todas las sesiones. El
    enlace del correo apunta a la dirección desde la que se pidió el
    restablecimiento (`localhost`, `127.0.0.1` o el túnel temporal de
    Cloudflare), de modo que funciona igual en local y a través del túnel;
    con cualquier otro dominio se usa `APP_URL`.
-   Perfil con foto, biografía, estilo de juego, clase favorita y
    visibilidad de los personajes. El cambio de contraseña está oculto en
    un desplegable.
-   Roles `user` y `admin`, baja de usuarios y perfiles públicos.

### Social

-   Búsqueda de usuarios por nombre de usuario, perfiles públicos y
    solicitudes de amistad.
-   Insignia en el menú y aviso emergente cuando llega una solicitud nueva.

### Campañas

-   Crear, listar, consultar, editar y eliminar campañas, con portada.
-   El creador queda registrado como Dungeon Master (DM) y miembro.
-   «Mis campañas» (las que dirige el usuario) y «Otras campañas» (las
    que juega).
-   Código de invitación de 8 caracteres, renovable por el DM.
-   Doble aprobación: un personaje entra en una campaña con el visto bueno
    de su dueño y del DM (solicitud con código o invitación del DM).
-   Paneles de sesiones, lugares, PNJ, personajes y encuentros, con hojas
    de detalle laterales y página propia por elemento.
-   Exportación de la campaña a PDF con la estética de la aplicación
    (cabecera violeta con la portada de la campaña, secciones y fichas en
    tarjetas). Personajes y PNJ aparecen con su foto en un círculo a la
    izquierda; si alguno no tiene foto se muestra su inicial para mantener
    la alineación. Cada ficha cabe entera en una página
    (`resources/js/services/campaignPdf.js`).

### Personajes y fichas

-   Formulario de creación en siete pasos con resumen lateral.
-   Raza, subraza, trasfondo, clases (multiclase), seis características
    con tres métodos (manual, array estándar y compra de puntos),
    personalidad, retrato y notas. Validación en cliente y servidor.
-   Creación a nivel alto con plan de niveles y subida de nivel guiada
    (puntos de golpe, subclase, dotes y mejoras de característica).
-   Ficha interactiva y editable: cálculo de modificadores, bonificador de
    competencia, CA, habilidades, salvaciones, PG, iniciativa y velocidad.
-   Equipo, monedas, ataques y competencias editables; conjuros por clase con
    límites, conjuros manuales y espacios de conjuro.
-   Los conjuros se muestran como filas de ataque, con tirada de ataque o
    salvación (TS) y la CD calculada; con muchos conjuros hay buscador y
    desplazamiento propio.
-   Exportación a JSON y botón **Imprimir ficha**, que rellena la plantilla
    oficial PDF editable (`public/pdf/5E_CharacterSheet_Fillable.pdf`) con
    `pdf-lib` (`resources/js/services/characterPdf.js`). Los cuadros de
    texto de varias líneas (personalidad, ataques, competencias, rasgos y
    equipo) se rellenan con un tamaño de letra calculado para que el texto
    quepa en su cuadro.

### Contenido de campaña

-   PNJ con foto, características visibles u ocultas para los jugadores y
    apuntes privados de cada jugador.
-   Lugares jerárquicos, sesiones con fecha y resumen.
-   Encuentros de combate con monstruos del catálogo y bloques de
    estadísticas con tiradas.
-   Seguimiento de combate: iniciativa por combatiente, orden de turnos,
    contador de rondas, botón «Siguiente turno», turno que se salta a los
    derrotados y cierre del combate (solo el DM).

### Dados

-   Bandeja flotante (d4 a d100, modificador, ventaja y desventaja);
    minimizada se muestra como un d20.
-   Tiradas desde la ficha (características, salvaciones, habilidades,
    ataques, conjuros) y desde los monstruos, con repetición de la tirada.

### Catálogo D&D

-   Explorador en `/reglas` con siete categorías (razas, subrazas, clases,
    trasfondos, conjuros, monstruos y equipo), buscador y filtros con
    etiqueta.
-   El backend consulta D&D 5e API con tiempo máximo de espera y caché de
    un día; gestiona los errores y los elementos inexistentes.

### Administración

-   Panel solo para administradores: usuarios (baja y reactivación),
    personajes, campañas y alta de administradores, con barra de filtros.

### Interfaz

-   Dashboard con accesos rápidos, personajes y campañas recientes.
-   Paleta violeta con acento amarillo. La paleta anterior se conserva en
    `resources/css/app.classic.css` y se recupera con
    `localStorage.setItem('paleta', 'clasico')` y recargando.
-   Fondos animados opcionales en `public/images/bg/`: `fondo.mp4` (sin
    sonido) para inicio, acceso, registro y dashboard; `fondo2.mp4` para las
    listas de personajes y de campañas; y `fondo2.gif` para «Otras
    campañas». Sin archivo, la pantalla se ve igual. Los fondos en vídeo van
    a velocidad normal durante los tres primeros segundos y después se
    ralentizan de forma gradual hasta el 40 % de la velocidad al llegar al
    final, y vuelven a velocidad normal al repetirse
    (`resources/js/components/BackgroundMedia.vue`).

### Datos de ejemplo

`php artisan db:seed --class=DemoDataSeeder` crea cuatro usuarios
(`marta_dm`, `ana_t`, `luis_v`, `eva_r`; contraseña `password123`), personajes
para todos, tres campañas completas (sesiones, lugares, PNJ, personajes y
encuentros) y amistades entre todos. Solo para desarrollo.

**Métodos de características**

-   Manual: puntuaciones entre 1 y 20.
-   Array estándar: 15, 14, 13, 12, 10 y 8.
-   Compra de puntos: presupuesto de 27 puntos, máximo 15 por característica.

## Interfaz y rutas

  -----------------------------------------------------------------------
  Ruta                              Pantalla / función      Acceso
  --------------------------------- ----------------------- ------------------
  `/`                               Inicio                  Público

  `/login`                          Inicio de sesión        Sin sesión

  `/register`                       Registro                Sin sesión

  `/forgot-password`,               Recuperar contraseña    Sin sesión
  `/reset-password`

  `/dashboard`                      Panel principal         Autenticado

  `/characters`                     Mis personajes          Autenticado

  `/characters/create`              Crear personaje         Autenticado

  `/characters/:id`                 Ficha del personaje     Propietario,
                                                            compañeros o admin

  `/campaigns`                      Mis campañas            Autenticado

  `/campaigns/:id`                  Detalle de campaña      Miembros

  `/campaigns/:id/:tipo/:itemId`    Sesión, lugar, PNJ o    Miembros
                                    encuentro               (encuentros: DM)

  `/other-campaigns`                Otras campañas          Autenticado

  `/reglas`                         Catálogo D&D (API)      Autenticado

  `/profile`                        Mi perfil               Autenticado

  `/users/:username`                Perfil público          Autenticado

  `/friends`                        Amigos                  Autenticado

  `/admin`                          Administración          Solo administradores
  -----------------------------------------------------------------------

`/api-2014` redirige a `/reglas` y `/campaigns/:id/edit` redirige al
detalle de la campaña en modo edición.

## API REST

Las rutas del servidor se agrupan bajo `/api`. Registro, inicio de sesión,
recuperación de contraseña y catálogo D&D no requieren token; el resto usa
el middleware de Sanctum y las de administración, además, el middleware
`admin`.

  -----------------------------------------------------------------------
  Grupo                               Endpoints representativos
  ----------------------------------- -----------------------------------
  Autenticación                       `POST /register`, `POST /login`,
                                      `POST /logout`, `GET /me`,
                                      `POST /forgot-password`,
                                      `POST /reset-password`

  Perfil                              `GET/PATCH /profile`,
                                      `PATCH /profile/password`,
                                      `POST/DELETE /profile/avatar`,
                                      `GET /users/{username}`

  Amistades                           `GET /friends`, `GET /friends/summary`,
                                      `GET /friends/search`,
                                      `POST /friend-requests`,
                                      `POST /friend-requests/{id}/accept`

  Campañas                            `GET/POST /campaigns`,
                                      `GET /campaigns/joined`,
                                      `GET/PUT/DELETE /campaigns/{id}`,
                                      `POST /campaigns/{id}/invite-code`

  Solicitudes de campaña              `POST /campaign-join`,
                                      `GET /campaign-requests/mine`,
                                      `POST /campaign-requests/{id}/approve`

  Personajes                          `GET/POST /characters`,
                                      `GET/PUT/DELETE /characters/{id}`,
                                      `PATCH /characters/{id}/details`,
                                      `POST /characters/{id}/image`

  Clases y niveles                    `/characters/{id}/classes`,
                                      `.../level-up-options`, `.../level-up`

  Magia                               `.../subclass-options`, `.../spell-options`,
                                      `GET /characters/{id}/spellcasting`,
                                      `PATCH /characters/{id}/spell-slots/{id}`

  Ficha                               `/characters/{id}/inventory`,
                                      `/characters/{id}/spells`,
                                      `PUT /characters/{id}/currency`,
                                      `/characters/{id}/proficiencies`,
                                      `/characters/{id}/attacks`

  NPCs                                `/campaigns/{id}/npcs`, `/npcs/{id}`,
                                      `/npcs/{id}/detail`, `/npcs/{id}/note`,
                                      `/npcs/{id}/attributes`

  Localizaciones                      `/campaigns/{id}/locations`,
                                      `/locations/{id}`

  Sesiones                            `/campaigns/{id}/sessions`,
                                      `/sessions/{id}`

  Encuentros                          `/campaigns/{id}/encounters`,
                                      `/encounters/{id}`,
                                      `POST /encounters/{id}/start`,
                                      `.../next-turn`, `.../end`

  Combatientes                        `/encounters/{id}/combatants`,
                                      `/combatants/{id}`

  Administración                      `/admin/stats`, `/admin/users`,
                                      `/admin/characters`, `/admin/campaigns`,
                                      `/admin/admins`

  Catálogo D&D                        `/dnd/monsters`, `/dnd/spells`,
                                      `/dnd/classes`, `/dnd/equipment`,
                                      `/dnd/races`, `/dnd/subraces`,
                                      `/dnd/backgrounds` (y `/{index}`)
  -----------------------------------------------------------------------

`routes/api.php` es la referencia definitiva de métodos HTTP, middleware y
parámetros. Los errores de validación responden con HTTP `422`, los recursos
sin acceso con `404` y las acciones prohibidas con `403`.

## Modelo de datos

El esquema se mantiene con 39 migraciones de Laravel y 22 modelos Eloquent.
Entre las entidades principales se encuentran:

-   `users`: cuentas, rol, foto, baja y datos de perfil.
-   `friendships`: solicitudes y amistades entre usuarios.
-   `campaigns`, `campaign_user`, `campaign_character` y
    `campaign_character_requests`: campañas, participantes, personajes y
    solicitudes o invitaciones pendientes.
-   `characters`: datos generales de las fichas, características, PG,
    velocidad y plan de niveles.
-   `character_classes` y `character_level_ups`: clases, nivel por clase e
    historial de subidas de nivel.
-   Tablas de ficha: `character_proficiencies`,
    `character_proficiency_overrides`, `character_inventory`,
    `character_attacks`, `character_spells`, `character_spell_slots` y
    `character_currency`.
-   `npcs`, `npc_attributes` y `npc_notes`: PNJ, sus características y los
    apuntes de cada jugador.
-   `locations`, `game_sessions`, `encounters` y `combatants`.
-   `notes`: notas de campaña (sin uso todavía).

Al borrar una campaña, un personaje, un PNJ o un usuario, sus datos
dependientes se eliminan en cascada. Las migraciones de
`database/migrations` definen el esquema exacto y prevalecen sobre esta
descripción resumida.

## Seguridad y permisos

-   Las contraseñas se almacenan mediante los mecanismos de hash de
    Laravel.
-   Sanctum valida los tokens enviados en la cabecera
    `Authorization: Bearer`.
-   El cierre de sesión invalida el token en el servidor.
-   Las rutas privadas del frontend redirigen a usuarios no
    autenticados.
-   El backend vuelve a comprobar autenticación, pertenencia y permisos;
    la protección visual del cliente no sustituye a la autorización del
    servidor.
-   El acceso a campañas se restringe a sus miembros.
-   Las operaciones de administración de una campaña corresponden al DM.
-   Los datos recibidos se validan en el servidor.
-   Las imágenes de personaje deben cumplir los formatos y límites
    configurados por el backend.

-   Cabeceras de seguridad en todas las respuestas (`SecurityHeaders`):
    `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`,
    `Permissions-Policy`, COOP, HSTS bajo HTTPS y CSP en modo informe.
-   Límite de intentos (`throttle`) en registro, inicio de sesión,
    recuperación y cambio de contraseña, búsqueda de amigos, solicitudes de
    amistad y unión a campañas.
-   Doble aprobación para incorporar personajes a una campaña; las
    características ocultas de los PNJ y los apuntes de otros jugadores no
    se envían a quien no debe verlos.
-   Confirmaciones de borrado con diálogo propio y avisos de error visibles.

En despliegues públicos se debe usar `APP_DEBUG=false`, una clave
`APP_KEY` segura, credenciales propias, HTTPS y un servidor de correo real
para la recuperación de contraseña (por defecto el correo se escribe en el
registro; véase «Correo de recuperación de contraseña»).

### Docker

-   La base de datos no publica puertos: solo la aplicación llega a ella.
-   La aplicación solo escucha en `127.0.0.1`; el acceso público, si se
    quiere, es por el túnel temporal de Cloudflare.
-   `no-new-privileges` en todos los contenedores.
-   El contenedor se niega a arrancar con `APP_KEY` vacío o `APP_DEBUG=true`
    en producción.
-   Volúmenes para la base de datos y las imágenes subidas.

## Instalación en local

### Requisitos

-   PHP compatible con `composer.json` (el entorno de desarrollo
    utilizado dispone de PHP 8.5).
-   Composer.
-   Node.js y npm.
-   MySQL o MariaDB.
-   Git.

### Pasos

``` bash
git clone https://github.com/ty0410/dnd-campaign-manager.git
cd dnd-campaign-manager

composer install
npm install
```

Copia el archivo de entorno:

``` powershell
Copy-Item .env.example .env
```

Configura la conexión a una base de datos creada previamente en `.env`.
Después:

``` bash
php artisan key:generate
php artisan migrate
```

En una terminal:

``` bash
npm run dev
```

En otra:

``` bash
php artisan serve
```

Laravel mostrará la dirección local, normalmente
`http://127.0.0.1:8000`.

Para compilar los recursos:

``` bash
npm run build
```

## Ejecución con Docker

Hace falta Docker: Docker Desktop en Windows y macOS, o Docker Engine con el
plugin de Compose en Linux. Desde la raíz del proyecto:

En Windows (PowerShell):

``` powershell
powershell -ExecutionPolicy Bypass -File .\scripts\docker-up.ps1
```

En Linux:

``` bash
bash scripts/docker-up.sh
```

En Linux, tu usuario debe poder usar Docker (`sudo usermod -aG docker $USER` y
volver a iniciar sesión).

La primera vez crea `.env.docker` (no se sube al repositorio) con una
`APP_KEY` y contraseñas aleatorias, construye las imágenes, arranca la
aplicación y la base de datos, y crea el administrador. La web queda en
`http://localhost:8080`; el correo y la contraseña del administrador se
muestran al terminar y quedan guardados en `.env.docker`.

Opciones del script (en Linux son `--tunel` y `--datos`):

-   `-Tunel`: además publica una URL temporal de Cloudflare
    (`https://xxxx.trycloudflare.com`). Es pública y sin protección, y cambia
    en cada arranque: no la dejes encendida con datos reales.
-   `-Datos`: carga datos de ejemplo (usuarios, campañas y personajes).

Comandos útiles:

``` powershell
docker compose --env-file .env.docker ps          # estado
docker compose --env-file .env.docker logs -f app # registros
docker compose --env-file .env.docker down        # parar (conserva los datos)
powershell -ExecutionPolicy Bypass -File .\scripts\docker-reset.ps1   # borrar datos y empezar de cero (Windows)
bash scripts/docker-reset.sh                                            # lo mismo en Linux
```

> `down -v` y `docker-reset.ps1` eliminan los volúmenes: se pierden la base
> de datos y las imágenes subidas.

### Correo de recuperación de contraseña

Por defecto (`MAIL_MAILER=log`) no se envía ningún correo: el enlace de
restablecimiento se escribe en el registro y se consulta con
`docker compose --env-file .env.docker logs app`. Para enviar correos reales
se rellenan las variables `MAIL_*` de `.env.docker`. Ejemplo con Gmail (requiere
verificación en dos pasos y una contraseña de aplicación, no la contraseña
normal de la cuenta):

``` text
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=tu_cuenta@gmail.com
MAIL_PASSWORD=contraseña_de_aplicacion
MAIL_FROM_ADDRESS=tu_cuenta@gmail.com
```

Después se reinicia con `docker compose --env-file .env.docker up -d`. Como
el enlace usa la dirección desde la que se pide el restablecimiento, no hace
falta cambiar `APP_URL` al usar el túnel de Cloudflare.

## Publicación temporal con Cloudflare Tunnel

Para enseñar la aplicación a otra persona sin abrir puertos del router:

``` powershell
powershell -ExecutionPolicy Bypass -File .\scripts\docker-up.ps1 -Tunel   # Windows
bash scripts/docker-up.sh --tunel                                         # Linux
```

El script muestra una URL `https://xxxx.trycloudflare.com` que apunta a la
aplicación. La URL es pública, no tiene protección adicional y cambia en cada
arranque; apaga el túnel (`docker compose --env-file .env.docker --profile tunnel down`)
cuando termines y no lo uses con datos reales.

## Pruebas

``` bash
php artisan test      # PHPUnit: autenticación, administración, campañas,
                      # perfil, amistades, PNJ, conjuros, subida de nivel,
                      # monedas, turnos de encuentros, cabeceras de
                      # seguridad y modelo de personaje
npm test              # Vitest: dados, formato, multiclase, filtros del
                      # catálogo, tiradas de conjuro y monstruos
```

Las pruebas de PHP están en `tests/Feature` y las de JavaScript en
`tests/js`. Se ejecutan sobre una base de datos de pruebas, no sobre los
datos reales.

## Estructura del proyecto

``` text
app/
  Http/Controllers/Api/   Controladores de la API
  Models/                 Modelos Eloquent
  Services/               Cálculos y servicios externos
bootstrap/                 Arranque de Laravel
config/                    Configuración
database/
  migrations/              Esquema de base de datos
  seeders/                 Datos iniciales
docker/                    Recursos auxiliares Docker
scripts/                   Arranque y reinicio con Docker (.ps1 para Windows, .sh para Linux)
public/                    Punto de entrada web
  images/bg/               Fondos animados opcionales (fondo.mp4, fondo2.mp4, fondo2.gif)
  pdf/                     Plantilla PDF de la ficha
resources/
  js/
    components/            Componentes Vue
    router/                Rutas y guards del frontend
    services/              Cliente API y autenticación
    views/                 Pantallas Vue
  css/                     Estilos (app.css y copia de la paleta anterior)
routes/
  api.php                  API REST
  web.php                  Entrada de la SPA
tests/                     Pruebas PHPUnit (Feature) y Vitest (js)
Dockerfile                 Imagen de la aplicación
compose.yaml               Servicios Docker
```

## Aviso legal

Proyecto educativo sin ánimo de lucro. *Dungeons & Dragons* es una marca de
Wizards of the Coast; este proyecto no está afiliado ni respaldado por ella.
Los datos del juego proceden de [D&D 5e API](https://www.dnd5eapi.co/), basada
en el SRD 5.1 publicado bajo licencia OGL 1.0a.
