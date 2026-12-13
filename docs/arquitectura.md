# Arquitectura del proyecto

## Visión general

El proyecto sigue una arquitectura desacoplada donde **PHP es la única fuente de verdad** para las reglas de negocio, la autenticación, la persistencia y el acceso al catálogo musical. Tanto la **vista PHP/HTML** como la **interfaz React** consumen exactamente las mismas reglas y los mismos datos confirmados por el servidor.

```text
+-----------------------+             +----------------------------+
|  Navegador (React)    |  HTTP/JSON  |  Vite Dev Server (:5174)   |
|  frontend/src/lib/    +------------>+  Proxy /api y /audio       |
|  api.js               |  Cookie +   +-------------+--------------+
+-----------------------+  CSRF                     |
                                                    v
+-----------------------+             +----------------------------+
|  Navegador (PHP/HTML) |  HTTP Form  |  Apache + PHP 8.5 (:8093)  |
|  /php/carton.php      +------------>+  backend/public/           |
+-----------------------+             |  backend/lib/ (:ro)        |
                                      +------+--------------+------+
                                             |              |
                                      PDO    |              | HTTPS cURL
                                             v              v
                                    +----------------+  +------------------+
                                    | MariaDB 11.4   |  | Supabase REST    |
                                    | usuarios       |  | public.canciones |
                                    | partidas       |  | (RLS active=true)|
                                    | partida_       |  +------------------+
                                    |  canciones     |
                                    +----------------+
```

## Capas y responsabilidades

### 1. Librerías privadas de negocio (`backend/lib/`, montadas fuera de `/var/www/html` en `:ro`)
- `bootstrap.php`: configuración de errores (`display_errors=0`, `log_errors=1`) y carga ordenada de módulos.
- `http.php`: excepción `ErrorApi`, respuestas JSON uniformes (`{ok:true,data:...}` / `{ok:false,error:{code,message}}`), control de método HTTP (`405`) y lectura segura de JSON (`400`).
- `db.php`: conexión singleton PDO a MariaDB mediante variables de entorno, sentencias preparadas reales (`ATTR_EMULATE_PREPARES=false`).
- `supabase.php`: consulta HTTPS vía cURL a PostgREST filtrando `active=eq.true`, sin exponer claves ni detalles internos ante fallos (`502`).
- `emociones.php`: catálogo cerrado de las 12 emociones (slug, nombre y color) y los 4 temas musicales.
- `juego.php`: reglas puras del bingo independientes de SQL y de la interfaz:
  - Validación de filtros (`simple`: 1 emoción ≥ 9 canciones; `mix`: 2 emociones distintas, 5 + 4 canciones; temas opcionales).
  - Construcción del cartón 3×3 (`posicion_carton` `0..8`) y del sorteo (`9..15` canciones sin duplicados, incluyendo siempre las 9 del cartón).
  - Validación de marcas (solo partidas activas, casilla perteneciente al cartón, no repetida y ya sorteada con `posicion_sorteo <= ronda`).
  - Detección de premios: **Línea** solo en filas horizontales (`[0,1,2]`, `[3,4,5]`, `[6,7,8]`; nunca diagonales ni columnas) y **Bingo** al marcar las 9 casillas (`estado='finished'`).
- `auth.php`: registro y login con `password_hash`/`password_verify`, cookie de sesión `BINGO_SESSID` (`HttpOnly`, `SameSite=Lax`, modo estricto), regeneración de ID al iniciar sesión, validación de sesión (`401`) y protección CSRF (`X-CSRF-Token` en API y campo oculto en formularios PHP/HTML).
- `partidas.php`: persistencia compartida por API y vista PHP/HTML:
  - Creación transaccional con idempotencia garantizada por `UNIQUE(usuario_id, request_id)`.
  - Aislamiento estricto entre cuentas (`WHERE id = :id AND usuario_id = :uid`, devolviendo `404` si es ajena).
  - Control de concurrencia optimista mediante `version` con bloqueo `FOR UPDATE` (conflicto → `409`).
  - Formateo seguro: no expone el orden de canciones que aún no han salido en el sorteo.

### 2. Interfaz HTTP/JSON (`backend/public/api/`)
Expone los 11 endpoints requeridos por el contrato para React y pruebas automatizadas.

### 3. Interfaz PHP/HTML (`backend/public/php/carton.php`)
Interfaz server-side que invoca directamente `auth.php`, `juego.php` y `partidas.php`, escapando toda salida dinámica con `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`. Cualquier partida creada o modificada desde React se refleja inmediatamente en `/php/carton.php` y viceversa.

### 4. Interfaz React (`frontend/src/`)
- `lib/api.js`: único archivo con llamadas `fetch`, con `credentials: 'same-origin'` y envío automático de `X-CSRF-Token`.
- Componentes separados (`AuthPanel`, `SelectorEmocion`, `PanelSorteo`, `Carton`, `Cancion`, `HistorialPartidas`): renderizan únicamente el estado confirmado por PHP, recargan la partida automáticamente ante HTTP `409`, adaptan los colores a la emoción simple o doble en modo mix, coordinan la reproducción de audio tras interacción del usuario y respetan `prefers-reduced-motion`.

## Modelo de datos (MariaDB)

- **`usuarios`**: `id`, `email` (UNIQUE), `alias`, `password_hash`, `creado_en`.
- **`partidas`**: `id`, `usuario_id` (FK CASCADE), `modo` (`simple`|`mix`), `filtros` (JSON), `estado` (`active`|`finished`), `ronda`, `total_sorteo`, `version`, `linea`, `request_id` (UNIQUE por `usuario_id`), `creado_en`, `actualizado_en`.
- **`partida_canciones`**: `id`, `partida_id` (FK CASCADE), `origen_id`, copia inmutable de metadatos (`title`, `artist`, `audio_path`, `theme_slug`, `emotion_slug`), `posicion_sorteo` (`1..15`, UNIQUE por partida), `posicion_carton` (`0..8` o `NULL`, UNIQUE por partida) y `marcada`.
