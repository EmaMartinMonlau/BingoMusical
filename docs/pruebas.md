# Pruebas y verificación del proyecto

## 1. Pruebas unitarias de reglas del juego (sin React ni SQL)

Ejecutadas mediante `php backend/tests/probar_juego.php` sobre `backend/lib/juego.php`:

| Caso probado | Resultado esperado | Estado |
| :--- | :--- | :--- |
| Solo 8 canciones elegibles en modo simple | Rechaza creación (`422 insufficient_songs`) | OK |
| Mix con 4 `calma` + 10 `energia` | Rechaza indicando que faltan canciones de Calma (`422`) | OK |
| Modo simple válido (10 `euforia`) | Cartón de 9 distintas y sorteo de 10 sin duplicados | OK |
| Modo mix válido (10 `euforia` + 5 `melancolia`) | Cartón con exactamente 5 + 4 y sorteo de 15 sin duplicados | OK |
| Marcar antes del sorteo (`ronda = 0` o `posicion_sorteo > ronda`) | Rechaza (`409 song_not_drawn`) | OK |
| Repetir marca o marcar en partida finalizada | Rechaza (`409 already_marked` / `409 game_finished`) | OK |
| Marcas `0, 1, 2` | Detecta línea horizontal (`linea=true`, `bingo=false`, `active`) | OK |
| Marcas `0, 4, 8` (diagonal), `2, 4, 6` y `0, 3, 6` (columna) | No detecta línea (`linea=false`) | OK |
| Las 9 casillas `0..8` marcadas | Detecta bingo y finaliza (`bingo=true`, `estado='finished'`) | OK |
| Canciones con `active=false` | Se excluyen del filtrado | OK |

---

## 2. Pruebas de entorno, catálogo y seguridad HTTP

| Prueba | Verificación ejecutada | Resultado |
| :--- | :--- | :--- |
| Arranque Docker | `docker compose ps` (`web` en `127.0.0.1:8093` y `mariadb:11.4` activos) y `php -m` (`pdo_mysql`, `curl`) | OK |
| Catálogo Supabase (`GET /api/catalogo.php`) | Devuelve `200`, `Content-Type: application/json`, 20 canciones activas (`euforia: 10`, `melancolia: 5`, `alegria: 5`) | OK |
| Método no permitido (`POST /api/catalogo.php`) | Devuelve `405` con cabecera `Allow: GET` y JSON de error | OK |
| Disponibilidad (`POST /api/disponibilidad.php`) | `200` en simple (`euforia`) y mix (`euforia + melancolia`); `422` en emoción desconocida, repetida en mix o sin canciones suficientes (`calma`) | OK |
| Higiene de Git | `.env`, `node_modules/`, `frontend/dist/` y `backend/public/audio/*.mp3` excluidos del repositorio | OK |

---

## 3. Pruebas extremo a extremo de autenticación, partidas y aislamiento

Ejecutadas mediante peticiones HTTP reales contra Apache + MariaDB + Supabase usando dos usuarios ficticios independientes (Usuario A y Usuario B):

| Funcionalidad | Comprobación realizada | Resultado |
| :--- | :--- | :--- |
| Registro y validaciones | Datos inválidos → `422`; alta válida → `201` sin `password_hash`; email repetido → `422 email_taken` | OK |
| Login y cookie segura | Contraseña errónea → `401`; login válido → `200` con cookie `BINGO_SESSID` (`HttpOnly`, `SameSite=Lax`) y `csrf_token` | OK |
| Sesión y CSRF | `GET /api/session.php` devuelve cuenta pública y CSRF; `POST /api/logout.php` sin CSRF → `403`, con CSRF → `200` | OK |
| Bloqueo tras logout | Tras cerrar sesión, `listar`, `leer`, `crear`, `avanzar`, `marcar` y `logout` devuelven `401` | OK |
| Creación e idempotencia | `POST /api/partidas/crear.php` crea partida en transacción (`201`, `active`, `ronda=0`, `version=1`); repetir `request_id` devuelve el mismo `id` sin duplicados | OK |
| Aislamiento entre usuarios | Usuario B intenta leer y avanzar la partida de Usuario A → `404 game_not_found`; su historial permanece vacío | OK |
| Reglas de sorteo y marcas | Marcar antes del sorteo → `409 song_not_drawn`; versión obsoleta → `409 version_conflict`; marca repetida → `409 already_marked` | OK |
| Línea, Bingo y bloqueo final | Partida completa hasta las 9 marcas confirma `linea=true`, `bingo=true` y `estado='finished'`; intentar marcar después → `409 game_finished` | OK |
| Persistencia e historial | Tras logout y re-login, `listar.php` y `leer.php` recuperan intactas las partidas creadas y su estado final | OK |

---

## 4. Pruebas de vista PHP/HTML, sincronía con API y compilación React

| Prueba | Verificación ejecutada | Resultado |
| :--- | :--- | :--- |
| Escape HTML en `/php/carton.php` | Registro con alias `<b>Prueba</b>` se renderiza escapado como `&lt;b&gt;Prueba&lt;/b&gt;` | OK |
| Juego completo en PHP/HTML | Login, creación de partida mix (`euforia + melancolia`), rechazo de marca antes del sorteo y avance de ronda | OK |
| Sincronía PHP/HTML ↔ API/React | `GET /api/partidas/leer.php?id=...` devuelve exactamente el mismo `id`, `modo`, `ronda` y `version` creados/avanzados desde `/php/carton.php` | OK |
| Centralización `fetch` en React | Comprobado que `fetch()` solo aparece en `frontend/src/lib/api.js` | OK |
| Calidad y compilación React | `npm run lint` (0 errores, 0 warnings) y `npm run build` completado sin errores | OK |
