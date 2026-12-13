<?php
declare(strict_types=1);

/**
 * Pruebas unitarias aisladas de las reglas de negocio (backend/lib/juego.php),
 * ejecutadas sin React ni SQL, según exige el enunciado (pág. 6).
 */

require_once __DIR__ . '/../lib/http.php';
require_once __DIR__ . '/../lib/emociones.php';
require_once __DIR__ . '/../lib/juego.php';

$pasadas = 0;
$fallidas = 0;

function probar(string $nombre, callable $fn): void
{
    global $pasadas, $fallidas;

    try {
        $fn();
        echo "[OK]   $nombre\n";
        $pasadas++;
    } catch (Throwable $e) {
        echo "[FAIL] $nombre -> {$e->getMessage()}\n";
        $fallidas++;
    }
}

function afirmar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

/**
 * Genera canciones sintéticas de prueba.
 *
 * @return list<array<string, mixed>>
 */
function crear_catalogo_prueba(array $cantidadesPorEmocion, string $tema = 'pop_latino'): array
{
    $lista = [];
    $id = 1;

    foreach ($cantidadesPorEmocion as $emocion => $cantidad) {
        for ($i = 1; $i <= $cantidad; $i++) {
            $lista[] = [
                'id' => $id,
                'title' => "Canción $id ($emocion)",
                'artist' => "Artista $id",
                'audio_path' => "/audio/test-$id.mp3",
                'theme_slug' => $tema,
                'emotion_slug' => $emocion,
                'active' => true,
            ];
            $id++;
        }
    }

    return $lista;
}

// Caso 1: Solo 8 canciones elegibles -> No se puede crear la partida.
probar('Solo 8 canciones elegibles en modo simple rechaza la creación', function (): void {
    $catalogo = crear_catalogo_prueba(['euforia' => 8]);
    $eval = evaluar_disponibilidad($catalogo, 'simple', ['euforia']);
    afirmar($eval['disponible'] === false, 'Debería indicar no disponible');

    $lanzo = false;
    try {
        construir_carton_y_sorteo($catalogo, 'simple', ['euforia']);
    } catch (ErrorApi $e) {
        $lanzo = ($e->status === 422 && $e->codigo === 'insufficient_songs');
    }
    afirmar($lanzo, 'Debería lanzar ErrorApi 422 insufficient_songs');
});

// Caso 2: Mix: 4 calma + 10 energía -> Se rechaza: faltan canciones de calma.
probar('Mix con 4 calma + 10 energía rechaza indicando que faltan de calma', function (): void {
    $catalogo = crear_catalogo_prueba(['calma' => 4, 'energia' => 10]);
    $eval = evaluar_disponibilidad($catalogo, 'mix', ['calma', 'energia']);
    afirmar($eval['disponible'] === false, 'Debería rechazar mix 4+10');
    afirmar(str_contains((string) $eval['motivo'], 'Calma'), 'El motivo debe mencionar Calma');

    $lanzo = false;
    try {
        construir_carton_y_sorteo($catalogo, 'mix', ['calma', 'energia']);
    } catch (ErrorApi $e) {
        $lanzo = ($e->status === 422 && $e->codigo === 'insufficient_songs');
    }
    afirmar($lanzo, 'Debería lanzar ErrorApi 422');
});

// Caso 3: Construcción válida en modo simple (10 euforia) y modo mix (10 euforia + 5 melancolía).
probar('Modo simple válido genera 9 en cartón y 9..15 en sorteo sin duplicados', function (): void {
    $catalogo = crear_catalogo_prueba(['euforia' => 10, 'melancolia' => 5]);
    $res = construir_carton_y_sorteo($catalogo, 'simple', ['euforia']);

    afirmar($res['total_sorteo'] === 10, 'Debe sortear 10 canciones (entre 9 y 15)');
    $ids = array_column($res['canciones_partida'], 'origen_id');
    afirmar(count($ids) === count(array_unique($ids)), 'No puede haber canciones duplicadas');

    $enCarton = array_filter($res['canciones_partida'], fn($c) => $c['posicion_carton'] !== null);
    afirmar(count($enCarton) === 9, 'El cartón debe tener exactamente 9 canciones');
    foreach ($enCarton as $c) {
        afirmar($c['emotion_slug'] === 'euforia', 'Todas las canciones deben ser de euforia');
    }
});

probar('Modo mix válido (10 euforia + 5 melancolía) genera 5+4 en cartón y 15 en sorteo', function (): void {
    $catalogo = crear_catalogo_prueba(['euforia' => 10, 'melancolia' => 5]);
    $res = construir_carton_y_sorteo($catalogo, 'mix', ['euforia', 'melancolia']);

    afirmar($res['total_sorteo'] === 15, 'Debe sortear 15 canciones (tope máximo)');
    $enCarton = array_filter($res['canciones_partida'], fn($c) => $c['posicion_carton'] !== null);
    afirmar(count($enCarton) === 9, 'El cartón debe tener 9 casillas');

    $conteo = ['euforia' => 0, 'melancolia' => 0];
    foreach ($enCarton as $c) {
        $conteo[$c['emotion_slug']]++;
    }
    afirmar($conteo['euforia'] === 5 && $conteo['melancolia'] === 4, 'En mix deben ser 5 de la 1ª y 4 de la 2ª');
});

// Caso 4: Marcar antes del sorteo -> No se permite.
probar('Marcar antes del sorteo (ronda 0 o posicion_sorteo > ronda) se rechaza', function (): void {
    $lanzoRonda0 = false;
    try {
        validar_marca(
            ['estado' => 'active', 'ronda' => 0],
            ['posicion_carton' => 0, 'posicion_sorteo' => 1, 'marcada' => false]
        );
    } catch (ErrorApi $e) {
        $lanzoRonda0 = ($e->status === 409 && $e->codigo === 'song_not_drawn');
    }
    afirmar($lanzoRonda0, 'No debe permitir marcar en ronda 0');

    $lanzoNoSalio = false;
    try {
        validar_marca(
            ['estado' => 'active', 'ronda' => 2],
            ['posicion_carton' => 4, 'posicion_sorteo' => 5, 'marcada' => false]
        );
    } catch (ErrorApi $e) {
        $lanzoNoSalio = ($e->status === 409 && $e->codigo === 'song_not_drawn');
    }
    afirmar($lanzoNoSalio, 'No debe permitir marcar canción con posicion_sorteo > ronda');
});

// Caso 5: Repetir marca o marcar tras bingo -> No se permite.
probar('Repetir marca o modificar tras partida finalizada se rechaza con 409', function (): void {
    $lanzoRepetida = false;
    try {
        validar_marca(
            ['estado' => 'active', 'ronda' => 3],
            ['posicion_carton' => 1, 'posicion_sorteo' => 2, 'marcada' => true]
        );
    } catch (ErrorApi $e) {
        $lanzoRepetida = ($e->status === 409 && $e->codigo === 'already_marked');
    }
    afirmar($lanzoRepetida, 'No debe permitir marcar una casilla ya marcada');

    $lanzoTerminada = false;
    try {
        validar_marca(
            ['estado' => 'finished', 'ronda' => 9],
            ['posicion_carton' => 2, 'posicion_sorteo' => 3, 'marcada' => false]
        );
    } catch (ErrorApi $e) {
        $lanzoTerminada = ($e->status === 409 && $e->codigo === 'game_finished');
    }
    afirmar($lanzoTerminada, 'No debe permitir modificar tras bingo');
});

// Caso 6: Marcas 0, 1 y 2 -> Línea horizontal.
probar('Marcas 0, 1 y 2 detectan línea horizontal (y no bingo)', function (): void {
    $premios = evaluar_premios([0, 1, 2]);
    afirmar($premios['linea'] === true, '0, 1 y 2 deben formar línea');
    afirmar($premios['bingo'] === false, '0, 1 y 2 no son bingo');
    afirmar($premios['estado'] === 'active', 'La partida sigue activa tras línea');
});

// Caso 7: Marcas 0, 4 y 8 -> No es línea (diagonal).
probar('Marcas 0, 4 y 8 (diagonal) NO detectan línea', function (): void {
    afirmar(detectar_linea([0, 4, 8]) === false, 'La diagonal 0,4,8 no es línea');
    afirmar(detectar_linea([2, 4, 6]) === false, 'La diagonal 2,4,6 no es línea');
    afirmar(detectar_linea([0, 3, 6]) === false, 'Una columna vertical no es línea');
});

// Caso 8: 9 casillas válidas marcadas -> Bingo y final de partida.
probar('Las 9 casillas marcadas detectan bingo y finalizan la partida', function (): void {
    $premios = evaluar_premios([0, 1, 2, 3, 4, 5, 6, 7, 8]);
    afirmar($premios['linea'] === true, 'Debe indicar línea');
    afirmar($premios['bingo'] === true, 'Debe indicar bingo');
    afirmar($premios['estado'] === 'finished', 'Debe finalizar la partida');
});

// Caso 9: active=false se excluye del filtrado.
probar('Canciones con active=false se ignoran al filtrar', function (): void {
    $catalogo = crear_catalogo_prueba(['euforia' => 9]);
    $catalogo[0]['active'] = false;
    $filtradas = filtrar_canciones($catalogo, ['euforia']);
    afirmar(count($filtradas) === 8, 'Debe quedar solo 8 canciones activas');
});

echo "\nResumen: $pasadas pasadas, $fallidas fallidas.\n";
exit($fallidas === 0 ? 0 : 1);
