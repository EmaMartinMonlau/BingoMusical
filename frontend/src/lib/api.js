let csrfTokenActual = '';

export function establecerCsrfToken(token) {
    csrfTokenActual = typeof token === 'string' ? token : '';
}

export function obtenerCsrfToken() {
    return csrfTokenActual;
}

export async function api(ruta, opciones = {}) {
    let respuesta;

    try {
        respuesta = await fetch(ruta, {
            ...opciones,
            credentials: 'same-origin',
        });
    } catch {
        throw new Error('No hay conexión con el servidor PHP');
    }

    let json;

    try {
        json = await respuesta.json();
    } catch {
        throw new Error('PHP no devolvió JSON válido');
    }

    if (!respuesta.ok || json?.ok !== true) {
        const error = new Error(
            json?.error?.message ?? `HTTP ${respuesta.status}`
        );
        error.status = respuesta.status;
        error.code = json?.error?.code;
        throw error;
    }

    return json.data;
}

export async function postJson(ruta, datos = {}, { conCsrf = false } = {}) {
    const headers = {
        'Content-Type': 'application/json',
    };

    if (conCsrf && csrfTokenActual) {
        headers['X-CSRF-Token'] = csrfTokenActual;
    }

    return api(ruta, {
        method: 'POST',
        headers,
        body: JSON.stringify(datos),
    });
}

// Catálogo y disponibilidad
export function obtenerCatalogo() {
    return api('/api/catalogo.php');
}

export function comprobarDisponibilidad({ modo, emociones, temas }) {
    return postJson('/api/disponibilidad.php', {
        modo,
        emociones,
        temas,
    });
}

// Autenticación y sesión
export async function obtenerSesion() {
    const data = await api('/api/session.php');
    establecerCsrfToken(data.csrf_token ?? '');
    return data;
}

export function registrarCuenta({ email, alias, password }) {
    return postJson('/api/register.php', { email, alias, password });
}

export async function iniciarSesion({ email, password }) {
    const data = await postJson('/api/login.php', { email, password });
    establecerCsrfToken(data.csrf_token ?? '');
    return data;
}

export async function cerrarSesion() {
    const data = await postJson('/api/logout.php', {}, { conCsrf: true });
    establecerCsrfToken('');
    return data;
}

// Partidas persistentes
export function crearPartida({ modo, emociones, temas, request_id }) {
    return postJson(
        '/api/partidas/crear.php',
        { modo, emociones, temas, request_id },
        { conCsrf: true }
    );
}

export function listarPartidas() {
    return api('/api/partidas/listar.php');
}

export function leerPartida(id) {
    return api(`/api/partidas/leer.php?id=${encodeURIComponent(id)}`);
}

export function avanzarSorteo({ partida_id, version }) {
    return postJson(
        '/api/partidas/avanzar.php',
        { partida_id, version },
        { conCsrf: true }
    );
}

export function marcarCasilla({ partida_id, posicion_carton, version }) {
    return postJson(
        '/api/partidas/marcar.php',
        { partida_id, posicion_carton, version },
        { conCsrf: true }
    );
}
