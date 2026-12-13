<?php
declare(strict_types=1);

const TAMANO_CARTON = 9;
const MIN_SORTEO = 9;
const MAX_SORTEO = 15;
const MIX_PRIMERA_EMOCION = 5;
const MIX_SEGUNDA_EMOCION = 4;

const LINEAS_HORIZONTALES = [
    [0, 1, 2],
    [3, 4, 5],
    [6, 7, 8],
];

/**
 * Normaliza y valida los filtros de creación o disponibilidad de partida.
 * Acepta tanto nombres en español (modo, emociones, temas) como en inglés
 * (mode, emotions, emotion, themes) para compatibilidad con el contrato.
 *
 * @return array{modo: string, emociones: list<string>, temas: list<string>}
 */
function validar_filtros_partida(array $entrada): array
{
    $modoRaw = $entrada['modo'] ?? $entrada['mode'] ?? null;

    if ($modoRaw === null) {
        if (array_key_exists('emociones', $entrada) || array_key_exists('emotions', $entrada)) {
            $lista = $entrada['emociones'] ?? $entrada['emotions'];
            $modoRaw = (is_array($lista) && count($lista) === 2) ? 'mix' : 'simple';
        } else {
            $modoRaw = 'simple';
        }
    }

    if (!is_string($modoRaw) || !in_array($modoRaw, ['simple', 'mix'], true)) {
        throw new ErrorApi(
            422,
            'invalid_mode',
            'El modo debe ser simple o mix'
        );
    }

    if (array_key_exists('emociones', $entrada)) {
        $emocionesRaw = $entrada['emociones'];
    } elseif (array_key_exists('emotions', $entrada)) {
        $emocionesRaw = $entrada['emotions'];
    } elseif (array_key_exists('emotion', $entrada)) {
        $emocionesRaw = [$entrada['emotion']];
    } else {
        $emocionesRaw = [];
    }

    if (!is_array($emocionesRaw) || !array_is_list($emocionesRaw)) {
        throw new ErrorApi(
            422,
            'invalid_emotion',
            'Las emociones deben enviarse como una lista'
        );
    }

    $emociones = [];
    foreach ($emocionesRaw as $emo) {
        if (!es_emocion_valida($emo)) {
            throw new ErrorApi(
                422,
                'invalid_emotion',
                'La emoción seleccionada no es válida'
            );
        }
        $emociones[] = $emo;
    }

    if ($modoRaw === 'simple') {
        if (count($emociones) !== 1) {
            throw new ErrorApi(
                422,
                'invalid_emotion',
                'En modo simple debes seleccionar exactamente 1 emoción'
            );
        }
    } else {
        if (count($emociones) !== 2) {
            throw new ErrorApi(
                422,
                'invalid_emotion',
                'En modo mix debes seleccionar exactamente 2 emociones'
            );
        }
        if ($emociones[0] === $emociones[1]) {
            throw new ErrorApi(
                422,
                'duplicate_emotions',
                'En modo mix las dos emociones deben ser diferentes'
            );
        }
    }

    $temasRaw = $entrada['temas'] ?? $entrada['themes'] ?? [];

    if (!is_array($temasRaw) || !array_is_list($temasRaw)) {
        throw new ErrorApi(
            422,
            'invalid_themes',
            'Los temas deben ser una lista'
        );
    }

    $temas = [];
    foreach ($temasRaw as $tema) {
        if (!es_tema_valido($tema)) {
            throw new ErrorApi(
                422,
                'invalid_themes',
                'Uno de los temas no es válido'
            );
        }
        $temas[] = $tema;
    }

    return [
        'modo' => $modoRaw,
        'emociones' => $emociones,
        'temas' => array_values(array_unique($temas)),
    ];
}

/**
 * Filtra canciones activas sin duplicados por id, aplicando filtros opcionales de emociones y temas.
 *
 * @param array<int, array<string, mixed>> $catalogo
 * @param list<string> $emociones
 * @param list<string> $temas
 * @return list<array<string, mixed>>
 */
function filtrar_canciones(array $catalogo, array $emociones = [], array $temas = []): array
{
    $resultado = [];
    $vistos = [];

    foreach ($catalogo as $cancion) {
        if (!is_array($cancion) || !isset($cancion['id'])) {
            continue;
        }

        if (array_key_exists('active', $cancion) && $cancion['active'] !== true) {
            continue;
        }

        $id = (int) $cancion['id'];
        if (isset($vistos[$id])) {
            continue;
        }

        $emotionSlug = $cancion['emotion_slug'] ?? '';
        $themeSlug = $cancion['theme_slug'] ?? '';

        if ($emociones !== [] && !in_array($emotionSlug, $emociones, true)) {
            continue;
        }

        if ($temas !== [] && !in_array($themeSlug, $temas, true)) {
            continue;
        }

        $vistos[$id] = true;
        $resultado[] = $cancion;
    }

    return $resultado;
}

/**
 * Devuelve cuántas canciones activas tiene cada una de las 12 emociones bajo los temas indicados.
 *
 * @param array<int, array<string, mixed>> $catalogo
 * @param list<string> $temas
 * @return array<string, array{nombre: string, color: string, disponibles: int, simple: bool, mix_primera: bool, mix_segunda: bool}>
 */
function resumen_disponibilidad_emociones(array $catalogo, array $temas = []): array
{
    $filtradasPorTema = filtrar_canciones($catalogo, [], $temas);
    $conteo = [];

    foreach (array_keys(EMOCIONES) as $slug) {
        $conteo[$slug] = 0;
    }

    foreach ($filtradasPorTema as $cancion) {
        $slug = (string) ($cancion['emotion_slug'] ?? '');
        if (isset($conteo[$slug])) {
            $conteo[$slug]++;
        }
    }

    $resumen = [];
    foreach (EMOCIONES as $slug => [$nombre, $color]) {
        $n = $conteo[$slug];
        $resumen[$slug] = [
            'nombre' => $nombre,
            'color' => $color,
            'disponibles' => $n,
            'simple' => $n >= TAMANO_CARTON,
            'mix_primera' => $n >= MIX_PRIMERA_EMOCION,
            'mix_segunda' => $n >= MIX_SEGUNDA_EMOCION,
        ];
    }

    return $resumen;
}

/**
 * Evalúa si existe disponibilidad suficiente en el catálogo para crear una partida con los filtros dados.
 *
 * @param array<int, array<string, mixed>> $catalogo
 * @param list<string> $emociones
 * @param list<string> $temas
 * @return array{disponible: bool, motivo: ?string, detalle: array<string, int>, total_elegibles: int}
 */
function evaluar_disponibilidad(array $catalogo, string $modo, array $emociones, array $temas = []): array
{
    if ($modo === 'simple') {
        $emo = $emociones[0];
        $elegibles = filtrar_canciones($catalogo, [$emo], $temas);
        $total = count($elegibles);
        $nombre = EMOCIONES[$emo][0] ?? $emo;

        if ($total < TAMANO_CARTON) {
            return [
                'disponible' => false,
                'motivo' => "No hay suficientes canciones de {$nombre}: disponibles {$total}, necesarias " . TAMANO_CARTON,
                'detalle' => [$emo => $total],
                'total_elegibles' => $total,
            ];
        }

        return [
            'disponible' => true,
            'motivo' => null,
            'detalle' => [$emo => $total],
            'total_elegibles' => $total,
        ];
    }

    // Modo mix: 5 de la primera emoción y 4 de la segunda.
    [$emo1, $emo2] = $emociones;
    $lista1 = filtrar_canciones($catalogo, [$emo1], $temas);
    $lista2 = filtrar_canciones($catalogo, [$emo2], $temas);
    $n1 = count($lista1);
    $n2 = count($lista2);
    $nombre1 = EMOCIONES[$emo1][0] ?? $emo1;
    $nombre2 = EMOCIONES[$emo2][0] ?? $emo2;

    $faltantes = [];
    if ($n1 < MIX_PRIMERA_EMOCION) {
        $faltantes[] = "faltan canciones de {$nombre1} (disponibles {$n1}, necesarias " . MIX_PRIMERA_EMOCION . ')';
    }
    if ($n2 < MIX_SEGUNDA_EMOCION) {
        $faltantes[] = "faltan canciones de {$nombre2} (disponibles {$n2}, necesarias " . MIX_SEGUNDA_EMOCION . ')';
    }

    if ($faltantes !== []) {
        return [
            'disponible' => false,
            'motivo' => 'No se puede crear la partida en modo mix: ' . implode('; ', $faltantes),
            'detalle' => [$emo1 => $n1, $emo2 => $n2],
            'total_elegibles' => $n1 + $n2,
        ];
    }

    return [
        'disponible' => true,
        'motivo' => null,
        'detalle' => [$emo1 => $n1, $emo2 => $n2],
        'total_elegibles' => $n1 + $n2,
    ];
}

/**
 * Mezcla una lista sin mutar el array original.
 *
 * @template T
 * @param list<T> $lista
 * @return list<T>
 */
function mezclar_lista(array $lista): array
{
    $copia = array_values($lista);
    $n = count($copia);

    for ($i = $n - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$copia[$i], $copia[$j]] = [$copia[$j], $copia[$i]];
    }

    return $copia;
}

/**
 * Construye el cartón 3x3 (9 canciones distintas) y el sorteo (entre 9 y 15 canciones distintas).
 * Todas las canciones del cartón están incluidas en el sorteo para garantizar que el bingo sea posible.
 *
 * @param array<int, array<string, mixed>> $catalogo
 * @param list<string> $emociones
 * @param list<string> $temas
 * @return array{
 *     canciones_partida: list<array{
 *         origen_id: int,
 *         title: string,
 *         artist: string,
 *         audio_path: string,
 *         theme_slug: string,
 *         emotion_slug: string,
 *         posicion_sorteo: int,
 *         posicion_carton: ?int,
 *         marcada: bool
 *     }>,
 *     total_sorteo: int
 * }
 */
function construir_carton_y_sorteo(array $catalogo, string $modo, array $emociones, array $temas = []): array
{
    $evaluacion = evaluar_disponibilidad($catalogo, $modo, $emociones, $temas);

    if (!$evaluacion['disponible']) {
        throw new ErrorApi(
            422,
            'insufficient_songs',
            $evaluacion['motivo'] ?? 'No hay canciones suficientes para crear la partida'
        );
    }

    if ($modo === 'simple') {
        $pool = mezclar_lista(filtrar_canciones($catalogo, [$emociones[0]], $temas));
        $carton = array_slice($pool, 0, TAMANO_CARTON);
        $sobrantes = array_slice($pool, TAMANO_CARTON);
    } else {
        $pool1 = mezclar_lista(filtrar_canciones($catalogo, [$emociones[0]], $temas));
        $pool2 = mezclar_lista(filtrar_canciones($catalogo, [$emociones[1]], $temas));

        $seleccion1 = array_slice($pool1, 0, MIX_PRIMERA_EMOCION);
        $seleccion2 = array_slice($pool2, 0, MIX_SEGUNDA_EMOCION);

        $carton = mezclar_lista(array_merge($seleccion1, $seleccion2));
        $sobrantes = mezclar_lista(array_merge(
            array_slice($pool1, MIX_PRIMERA_EMOCION),
            array_slice($pool2, MIX_SEGUNDA_EMOCION)
        ));
    }

    // Asignamos posiciones del cartón 0..8.
    $posicionesCartonPorId = [];
    foreach ($carton as $indice => $cancion) {
        $posicionesCartonPorId[(int) $cancion['id']] = $indice;
    }

    // Completamos el sorteo entre 9 y 15 canciones (incluyendo todas las 9 del cartón + extras disponibles).
    $maxExtras = MAX_SORTEO - TAMANO_CARTON;
    $extras = array_slice($sobrantes, 0, $maxExtras);
    $sorteo = mezclar_lista(array_merge($carton, $extras));

    $cancionesPartida = [];
    foreach ($sorteo as $indice => $cancion) {
        $origenId = (int) $cancion['id'];
        $cancionesPartida[] = [
            'origen_id' => $origenId,
            'title' => (string) ($cancion['title'] ?? ''),
            'artist' => (string) ($cancion['artist'] ?? ''),
            'audio_path' => (string) ($cancion['audio_path'] ?? ''),
            'theme_slug' => (string) ($cancion['theme_slug'] ?? ''),
            'emotion_slug' => (string) ($cancion['emotion_slug'] ?? ''),
            'posicion_sorteo' => $indice + 1,
            'posicion_carton' => $posicionesCartonPorId[$origenId] ?? null,
            'marcada' => false,
        ];
    }

    return [
        'canciones_partida' => $cancionesPartida,
        'total_sorteo' => count($cancionesPartida),
    ];
}

/**
 * Valida si una casilla puede ser marcada en el estado actual de la partida.
 * Lanza ErrorApi si la acción es inválida.
 *
 * @param array{estado: string, ronda: int} $partida
 * @param ?array{posicion_carton: mixed, posicion_sorteo: mixed, marcada: mixed} $cancion
 */
function validar_marca(array $partida, ?array $cancion): void
{
    if (($partida['estado'] ?? '') !== 'active') {
        throw new ErrorApi(
            409,
            'game_finished',
            'La partida ya ha finalizado y no admite más marcas'
        );
    }

    if ($cancion === null || $cancion['posicion_carton'] === null) {
        throw new ErrorApi(
            422,
            'invalid_cell',
            'La casilla seleccionada no pertenece al cartón'
        );
    }

    if ((bool) $cancion['marcada']) {
        throw new ErrorApi(
            409,
            'already_marked',
            'Esta casilla ya estaba marcada'
        );
    }

    $ronda = (int) ($partida['ronda'] ?? 0);
    $posicionSorteo = (int) ($cancion['posicion_sorteo'] ?? 0);

    if ($ronda < 1 || $posicionSorteo > $ronda) {
        throw new ErrorApi(
            409,
            'song_not_drawn',
            'No puedes marcar esta canción porque todavía no ha salido en el sorteo'
        );
    }
}

/**
 * Detecta si existe al menos una línea horizontal completa (0-1-2, 3-4-5 o 6-7-8).
 * Las diagonales y columnas no cuentan como línea.
 *
 * @param list<int> $posicionesMarcadas
 */
function detectar_linea(array $posicionesMarcadas): bool
{
    $mapa = [];
    foreach ($posicionesMarcadas as $pos) {
        $p = (int) $pos;
        if ($p >= 0 && $p < TAMANO_CARTON) {
            $mapa[$p] = true;
        }
    }

    foreach (LINEAS_HORIZONTALES as $fila) {
        if (isset($mapa[$fila[0]], $mapa[$fila[1]], $mapa[$fila[2]])) {
            return true;
        }
    }

    return false;
}

/**
 * Detecta si las 9 casillas del cartón (0..8) están marcadas.
 *
 * @param list<int> $posicionesMarcadas
 */
function detectar_bingo(array $posicionesMarcadas): bool
{
    $mapa = [];
    foreach ($posicionesMarcadas as $pos) {
        $p = (int) $pos;
        if ($p >= 0 && $p < TAMANO_CARTON) {
            $mapa[$p] = true;
        }
    }

    return count($mapa) === TAMANO_CARTON;
}

/**
 * Calcula los premios actuales a partir de las posiciones marcadas del cartón.
 *
 * @param list<int> $posicionesMarcadas
 * @return array{linea: bool, bingo: bool, estado: string}
 */
function evaluar_premios(array $posicionesMarcadas): array
{
    $bingo = detectar_bingo($posicionesMarcadas);
    $linea = $bingo || detectar_linea($posicionesMarcadas);

    return [
        'linea' => $linea,
        'bingo' => $bingo,
        'estado' => $bingo ? 'finished' : 'active',
    ];
}
