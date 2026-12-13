# Contrato de la API HTTP/JSON

Todos los endpoints devuelven `Content-Type: application/json; charset=utf-8` y `Cache-Control: no-store`.

- **Éxito**: `{"ok": true, "data": ...}`
- **Error**: `{"ok": false, "error": {"code": "...", "message": "..."}}`
- **Método no permitido**: HTTP `405` con cabecera `Allow`.
- **Rutas privadas**: requieren cookie de sesión válida (`401` si no existe). Los `POST` privados exigen además la cabecera `X-CSRF-Token` obtenida de `/api/login.php` o `/api/session.php` (`403` si falta o no coincide).

## Resumen de rutas

| Método y ruta | Acceso | Códigos esperados | Descripción |
| :--- | :--- | :--- | :--- |
| `GET /api/catalogo.php` | Pública | `200`, `502` | Lista canciones activas desde Supabase |
| `POST /api/disponibilidad.php` | Pública | `200`, `422` | Valida modo, emociones y temas contra catálogo real sin escribir en BD |
| `POST /api/register.php` | Pública | `201`, `422` | Registra nueva cuenta con `password_hash` |
| `POST /api/login.php` | Pública | `200`, `401` | Abre sesión y devuelve cuenta pública y `csrf_token` |
| `GET /api/session.php` | Pública | `200` | Devuelve estado de sesión, cuenta pública y `csrf_token` |
| `POST /api/logout.php` | Privada + CSRF | `200`, `401`, `403` | Cierra sesión y elimina la cookie `BINGO_SESSID` |
| `POST /api/partidas/crear.php` | Privada + CSRF | `201`, `200` (idemp.), `401`, `422` | Crea partida persistente en transacción (`request_id`) |
| `GET /api/partidas/listar.php` | Privada | `200`, `401` | Lista historial de partidas de la cuenta autenticada |
| `GET /api/partidas/leer.php?id=...` | Privada | `200`, `401`, `404`, `422` | Lee una partida propia (devuelve `404` si es ajena) |
| `POST /api/partidas/avanzar.php` | Privada + CSRF | `200`, `401`, `404`, `409`, `422` | Avanza una ronda validando `version` |
| `POST /api/partidas/marcar.php` | Privada + CSRF | `200`, `401`, `404`, `409`, `422` | Marca casilla validando sorteo, `version`, línea y bingo |

---

## Ejemplos de peticiones y respuestas

### 1. `GET /api/catalogo.php`
```json
{
  "ok": true,
  "data": [
    {
      "id": 4,
      "title": "Despacito",
      "artist": "Luis Fonsi",
      "audio_path": "/audio/despacito.mp3",
      "theme_slug": "urbano_latino",
      "emotion_slug": "euforia"
    }
  ]
}
```

### 2. `POST /api/disponibilidad.php`
**Request (modo mix):**
```json
{
  "modo": "mix",
  "emociones": ["euforia", "melancolia"],
  "temas": []
}
```
**Response `200`:**
```json
{
  "ok": true,
  "data": {
    "modo": "mix",
    "emociones": ["euforia", "melancolia"],
    "temas": [],
    "emotion": "euforia",
    "themes": [],
    "disponible": true,
    "total_elegibles": 15,
    "detalle": { "euforia": 10, "melancolia": 5 }
  }
}
```
**Response `422` (emoción sin canciones suficientes):**
```json
{
  "ok": false,
  "error": {
    "code": "insufficient_songs",
    "message": "No hay suficientes canciones de Calma: disponibles 0, necesarias 9"
  }
}
```

### 3. `POST /api/register.php`
**Request:**
```json
{
  "email": "ana@ejemplo.test",
  "alias": "Ana",
  "password": "ClaveSegura1!"
}
```
**Response `201`:**
```json
{
  "ok": true,
  "data": {
    "usuario": { "id": 3, "email": "ana@ejemplo.test", "alias": "Ana" }
  }
}
```

### 4. `POST /api/login.php`
**Request:**
```json
{
  "email": "ana@ejemplo.test",
  "password": "ClaveSegura1!"
}
```
**Response `200`:**
```json
{
  "ok": true,
  "data": {
    "usuario": { "id": 3, "email": "ana@ejemplo.test", "alias": "Ana" },
    "csrf_token": "64_caracteres_hex..."
  }
}
```
**Response `401`:**
```json
{
  "ok": false,
  "error": {
    "code": "invalid_credentials",
    "message": "Correo o contraseña incorrectos"
  }
}
```

### 5. `GET /api/session.php`
**Response `200` (con sesión):**
```json
{
  "ok": true,
  "data": {
    "autenticado": true,
    "usuario": { "id": 3, "email": "ana@ejemplo.test", "alias": "Ana" },
    "csrf_token": "64_caracteres_hex..."
  }
}
```

### 6. `POST /api/logout.php`
**Cabecera**: `X-CSRF-Token: <token>`  
**Response `200`:**
```json
{
  "ok": true,
  "data": { "cerrada": true }
}
```

### 7. `POST /api/partidas/crear.php`
**Cabecera**: `X-CSRF-Token: <token>`  
**Request:**
```json
{
  "modo": "mix",
  "emociones": ["euforia", "melancolia"],
  "temas": [],
  "request_id": "550e8400-e29b-41d4-a716-446655440000"
}
```
**Response `201`** (o `200` si el `request_id` ya existía, devolviendo la misma partida sin duplicados):
```json
{
  "ok": true,
  "data": {
    "id": 12,
    "modo": "mix",
    "emociones": ["euforia", "melancolia"],
    "temas": [],
    "estado": "active",
    "ronda": 0,
    "total_sorteo": 15,
    "version": 1,
    "linea": false,
    "bingo": false,
    "marcadas_total": 0,
    "puede_avanzar": true,
    "cancion_actual": null,
    "sorteo_salidas": [],
    "carton": [ "... 9 objetos con posicion_carton 0..8 ..." ]
  }
}
```

### 8. `GET /api/partidas/listar.php`
**Response `200`:** lista de resúmenes de partidas del usuario autenticado (`id`, `modo`, `emociones`, `temas`, `estado`, `ronda`, `total_sorteo`, `version`, `linea`, `bingo`, `marcadas_total`, `creado_en`, `actualizado_en`).

### 9. `GET /api/partidas/leer.php?id=12`
**Response `200`:** objeto completo de la partida (igual que `crear.php`). Si la partida no existe o pertenece a otro usuario devuelve **`404` (`game_not_found`)**.

### 10. `POST /api/partidas/avanzar.php`
**Cabecera**: `X-CSRF-Token: <token>`  
**Request:**
```json
{ "partida_id": 12, "version": 1 }
```
**Response `200`:** estado actualizado con `ronda` y `version` incrementadas y la nueva `cancion_actual`.  
**Errores `409`:** `version_conflict`, `game_finished`, `draw_exhausted`.

### 11. `POST /api/partidas/marcar.php`
**Cabecera**: `X-CSRF-Token: <token>`  
**Request:**
```json
{ "partida_id": 12, "posicion_carton": 0, "version": 2 }
```
**Response `200`:** estado actualizado con `marcada: true`, `version` incrementada y evaluación confirmada de `linea`, `bingo` y `estado`.  
**Errores `409`:** `version_conflict`, `song_not_drawn`, `already_marked`, `game_finished`.
