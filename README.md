# Bingo musical por temas y emociones

Práctica individual de **Desarrollo Web en Entorno Servidor (RA4)** que implementa un bingo musical personalizable con cuentas de usuario, selección de emociones (modo simple y mix) y temas, sorteo controlado por servidor, detección de línea y bingo, historial persistente y doble interfaz (**PHP/HTML** y **React**) sobre las mismas reglas de PHP.

## Tecnologías

- **Backend**: PHP 8.5 + Apache (Docker) con `pdo_mysql` y `curl`.
- **Frontend**: React + Vite (proxy `/api` y `/audio` hacia `http://localhost:8093`).
- **Base de datos transaccional**: MariaDB 11.4 (`usuarios`, `partidas`, `partida_canciones`).
- **Catálogo musical**: Supabase (PostgREST HTTPS con RLS de solo lectura para `active = true`).

## Estructura del proyecto

```text
asociacion-bingo-emociones/
├── compose.yaml
├── .env.example
├── .gitignore
├── docker/Dockerfile
├── backend/
│   ├── public/          (index.php, api/, php/, audio/)
│   ├── lib/             (bootstrap, http, db, supabase, emociones, juego, auth, partidas)
│   └── tests/           (probar_juego.php)
├── sql/
│   ├── mariadb/         (01-esquema.sql)
│   └── supabase/        (01-catalogo.sql, 02-datos.sql)
├── frontend/            (Vite + React)
└── docs/                (arquitectura.md, api.md, pruebas.md)
```

## Instalación y arranque

### 1. Configurar variables de entorno

Copia `.env.example` a `.env` y completa tus credenciales (el archivo `.env` está excluido en `.gitignore` y nunca debe subirse a Git):

```bash
cp .env.example .env
```

Variables requeridas en `.env`:
- `DB_PASSWORD`: contraseña del usuario `bingo_app` de MariaDB.
- `DB_ROOT_PASSWORD`: contraseña de `root` en MariaDB.
- `SUPABASE_URL`: URL base del proyecto de Supabase.
- `SUPABASE_PUBLISHABLE_KEY`: clave pública (`anon` / publishable) de solo lectura de Supabase.

### 2. Levantar PHP y MariaDB con Docker

```bash
docker compose config --quiet
docker compose up -d --build
docker compose ps
docker compose exec web php -m
```

### 3. Cargar el esquema de MariaDB

Aplica `sql/mariadb/01-esquema.sql` sobre la base `bingo` (solo la primera vez):

```bash
docker compose exec -T mariadb mariadb -u bingo_app -p"$DB_PASSWORD" bingo < sql/mariadb/01-esquema.sql
```

### 4. Preparar el catálogo en Supabase

En el **SQL Editor** de Supabase ejecuta en orden:
1. `sql/supabase/01-catalogo.sql` (creación de `public.canciones` + política RLS de solo lectura para `active = true`).
2. `sql/supabase/02-datos.sql` (carga de las 20 canciones autorizadas: 10 `euforia`, 5 `melancolia`, 5 `alegria`).

> **Nota sobre archivos de audio**: los archivos `.mp3` locales están excluidos del repositorio en `.gitignore` para no incluir audio sin autorización en la entrega. Para reproducir audio localmente, coloca los archivos `.mp3` correspondientes a las rutas `audio_path` dentro de `backend/public/audio/`.

### 5. Arrancar el frontend React

```bash
cd frontend
npm install
npm run dev -- --port 5174
```

## URLs de acceso

- **Servidor PHP (inicio)**: `http://localhost:8093/`
- **Vista PHP/HTML completa**: `http://localhost:8093/php/carton.php`
- **Interfaz React (Vite)**: `http://localhost:5174/`
- **API JSON**: `http://localhost:8093/api/...` (accesible también vía proxy desde `http://localhost:5174/api/...`)

## Documentación adicional

- [Arquitectura del sistema](docs/arquitectura.md)
- [Contrato de la API HTTP/JSON](docs/api.md)
- [Plan y resultados de pruebas](docs/pruebas.md)
