<?php
declare(strict_types=1);

function validar_request_id(mixed $valor): string
{
    if (!is_string($valor)) {
        throw new ErrorApi(
            422,
            'invalid_request_id',
            'El campo request_id es obligatorio'
        );
    }

    $id = trim($valor);
    if ($id === '' || strlen($id) < 8 || strlen($id) > 36 || !preg_match('/^[a-zA-Z0-9-]+$/', $id)) {
        throw new ErrorApi(
            422,
            'invalid_request_id',
            'El campo request_id debe tener entre 8 y 36 caracteres alfanuméricos o guiones'
        );
    }

    return $id;
}

function validar_entero_positivo(mixed $valor, string $campo): int
{
    if (is_int($valor)) {
        $num = $valor;
    } elseif (is_string($valor) && ctype_digit($valor)) {
        $num = (int) $valor;
    } else {
        throw new ErrorApi(422, 'invalid_' . $campo, "El campo {$campo} debe ser un entero positivo");
    }

    if ($num <= 0) {
        throw new ErrorApi(422, 'invalid_' . $campo, "El campo {$campo} debe ser mayor que cero");
    }

    return $num;
}

function validar_posicion_carton(mixed $valor): int
{
    if (is_int($valor)) {
        $pos = $valor;
    } elseif (is_string($valor) && ctype_digit($valor)) {
        $pos = (int) $valor;
    } else {
        throw new ErrorApi(422, 'invalid_cell', 'La posición del cartón debe estar entre 0 y 8');
    }

    if ($pos < 0 || $pos >= TAMANO_CARTON) {
        throw new ErrorApi(422, 'invalid_cell', 'La posición del cartón debe estar entre 0 y 8');
    }

    return $pos;
}

/**
 * Construye la representación completa y consistente de una partida confirmada por PHP.
 * No expone el orden de sorteo de canciones que todavía no han salido.
 *
 * @param array<string, mixed> $filaPartida
 * @param list<array<string, mixed>> $filasCanciones
 * @return array<string, mixed>
 */
function formatear_partida_completa(array $filaPartida, array $filasCanciones): array
{
    $filtros = json_decode((string) ($filaPartida['filtros'] ?? '{}'), true);
    if (!is_array($filtros)) {
        $filtros = [];
    }

    $emociones = is_array($filtros['emociones'] ?? null) ? array_values($filtros['emociones']) : [];
    $temas = is_array($filtros['temas'] ?? null) ? array_values($filtros['temas']) : [];

    $ronda = (int) $filaPartida['ronda'];
    $totalSorteo = (int) $filaPartida['total_sorteo'];
    $estado = (string) $filaPartida['estado'];

    $cartonPorPosicion = [];
    $sorteoSalidas = [];
    $cancionActual = null;
    $posicionesMarcadas = [];

    foreach ($filasCanciones as $fila) {
        $posSorteo = (int) $fila['posicion_sorteo'];
        $posCarton = $fila['posicion_carton'] === null ? null : (int) $fila['posicion_carton'];
        $marcada = (bool) $fila['marcada'];
        $haSalido = ($ronda >= 1 && $posSorteo <= $ronda);

        if ($posCarton !== null) {
            if ($marcada) {
                $posicionesMarcadas[] = $posCarton;
            }
            $cartonPorPosicion[$posCarton] = [
                'posicion_carton' => $posCarton,
                'origen_id' => (int) $fila['origen_id'],
                'title' => (string) $fila['title'],
                'artist' => (string) $fila['artist'],
                'audio_path' => (string) $fila['audio_path'],
                'theme_slug' => (string) $fila['theme_slug'],
                'emotion_slug' => (string) $fila['emotion_slug'],
                'marcada' => $marcada,
                'ha_salido' => $haSalido,
                'posicion_sorteo' => $haSalido ? $posSorteo : null,
            ];
        }

        if ($haSalido) {
            $itemSorteo = [
                'posicion_sorteo' => $posSorteo,
                'origen_id' => (int) $fila['origen_id'],
                'title' => (string) $fila['title'],
                'artist' => (string) $fila['artist'],
                'audio_path' => (string) $fila['audio_path'],
                'theme_slug' => (string) $fila['theme_slug'],
                'emotion_slug' => (string) $fila['emotion_slug'],
                'en_carton' => $posCarton !== null,
                'posicion_carton' => $posCarton,
                'marcada' => $marcada,
            ];
            $sorteoSalidas[] = $itemSorteo;

            if ($posSorteo === $ronda) {
                $cancionActual = $itemSorteo;
            }
        }
    }

    ksort($cartonPorPosicion);
    $premios = evaluar_premios($posicionesMarcadas);

    return [
        'id' => (int) $filaPartida['id'],
        'modo' => (string) $filaPartida['modo'],
        'emociones' => $emociones,
        'temas' => $temas,
        'estado' => $estado,
        'ronda' => $ronda,
        'total_sorteo' => $totalSorteo,
        'version' => (int) $filaPartida['version'],
        'linea' => (bool) $filaPartida['linea'] || $premios['linea'],
        'bingo' => $estado === 'finished' && $premios['bingo'],
        'marcadas_total' => count($posicionesMarcadas),
        'puede_avanzar' => $estado === 'active' && $ronda < $totalSorteo,
        'request_id' => (string) $filaPartida['request_id'],
        'creado_en' => (string) $filaPartida['creado_en'],
        'actualizado_en' => (string) $filaPartida['actualizado_en'],
        'cancion_actual' => $cancionActual,
        'sorteo_salidas' => $sorteoSalidas,
        'carton' => array_values($cartonPorPosicion),
    ];
}

/**
 * Busca una partida existente por (usuario_id, request_id) para garantizar idempotencia.
 *
 * @return ?array<string, mixed>
 */
function buscar_partida_por_request_id(int $usuarioId, string $requestId): ?array
{
    $pdo = conexion_db();
    $stmt = $pdo->prepare(
        'SELECT id FROM partidas WHERE usuario_id = :uid AND request_id = :rid LIMIT 1'
    );
    $stmt->execute([
        ':uid' => $usuarioId,
        ':rid' => $requestId,
    ]);
    $fila = $stmt->fetch();

    if (!$fila) {
        return null;
    }

    return leer_partida($usuarioId, (int) $fila['id']);
}

/**
 * Crea una partida persistente en MariaDB dentro de una transacción,
 * garantizando idempotencia por request_id.
 *
 * @param array<string, mixed> $entrada
 * @return array{partida: array<string, mixed>, creada: bool}
 */
function crear_partida(int $usuarioId, array $entrada): array
{
    $requestId = validar_request_id($entrada['request_id'] ?? null);
    $filtros = validar_filtros_partida($entrada);

    $existente = buscar_partida_por_request_id($usuarioId, $requestId);
    if ($existente !== null) {
        return [
            'partida' => $existente,
            'creada' => false,
        ];
    }

    $catalogo = obtenerCancionesSupabase();
    $generado = construir_carton_y_sorteo(
        $catalogo,
        $filtros['modo'],
        $filtros['emociones'],
        $filtros['temas']
    );

    $pdo = conexion_db();

    try {
        $pdo->beginTransaction();

        $stmtPartida = $pdo->prepare(
            'INSERT INTO partidas
                (usuario_id, modo, filtros, estado, ronda, total_sorteo, version, linea, request_id)
             VALUES
                (:usuario_id, :modo, :filtros, :estado, 0, :total_sorteo, 1, 0, :request_id)'
        );
        $stmtPartida->execute([
            ':usuario_id' => $usuarioId,
            ':modo' => $filtros['modo'],
            ':filtros' => json_encode([
                'emociones' => $filtros['emociones'],
                'temas' => $filtros['temas'],
            ], JSON_UNESCAPED_UNICODE),
            ':estado' => 'active',
            ':total_sorteo' => $generado['total_sorteo'],
            ':request_id' => $requestId,
        ]);

        $partidaId = (int) $pdo->lastInsertId();

        $stmtCancion = $pdo->prepare(
            'INSERT INTO partida_canciones
                (partida_id, origen_id, title, artist, audio_path, theme_slug, emotion_slug, posicion_sorteo, posicion_carton, marcada)
             VALUES
                (:partida_id, :origen_id, :title, :artist, :audio_path, :theme_slug, :emotion_slug, :posicion_sorteo, :posicion_carton, 0)'
        );

        foreach ($generado['canciones_partida'] as $cancion) {
            $stmtCancion->execute([
                ':partida_id' => $partidaId,
                ':origen_id' => $cancion['origen_id'],
                ':title' => $cancion['title'],
                ':artist' => $cancion['artist'],
                ':audio_path' => $cancion['audio_path'],
                ':theme_slug' => $cancion['theme_slug'],
                ':emotion_slug' => $cancion['emotion_slug'],
                ':posicion_sorteo' => $cancion['posicion_sorteo'],
                ':posicion_carton' => $cancion['posicion_carton'],
            ]);
        }

        $pdo->commit();

        return [
            'partida' => leer_partida($usuarioId, $partidaId),
            'creada' => true,
        ];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $codigoSql = (int) ($e->errorInfo[1] ?? 0);
        if ($e->getCode() === '23000' || $codigoSql === 1062) {
            $yaCreada = buscar_partida_por_request_id($usuarioId, $requestId);
            if ($yaCreada !== null) {
                return [
                    'partida' => $yaCreada,
                    'creada' => false,
                ];
            }
        }

        error_log('[partidas:crear] ' . $e->getMessage());
        throw new ErrorApi(
            500,
            'database_error',
            'No se pudo guardar la partida'
        );
    }
}

/**
 * Devuelve el historial de partidas pertenecientes únicamente al usuario autenticado.
 *
 * @return list<array<string, mixed>>
 */
function listar_partidas(int $usuarioId): array
{
    $pdo = conexion_db();
    $stmt = $pdo->prepare(
        'SELECT
            p.id,
            p.modo,
            p.filtros,
            p.estado,
            p.ronda,
            p.total_sorteo,
            p.version,
            p.linea,
            p.creado_en,
            p.actualizado_en,
            COALESCE(SUM(CASE WHEN pc.posicion_carton IS NOT NULL AND pc.marcada = 1 THEN 1 ELSE 0 END), 0) AS marcadas_total
         FROM partidas p
         LEFT JOIN partida_canciones pc ON pc.partida_id = p.id
         WHERE p.usuario_id = :uid
         GROUP BY p.id
         ORDER BY p.actualizado_en DESC, p.id DESC'
    );
    $stmt->execute([':uid' => $usuarioId]);
    $filas = $stmt->fetchAll();

    $resultado = [];
    foreach ($filas as $fila) {
        $filtros = json_decode((string) ($fila['filtros'] ?? '{}'), true);
        if (!is_array($filtros)) {
            $filtros = [];
        }

        $marcadas = (int) $fila['marcadas_total'];
        $estado = (string) $fila['estado'];

        $resultado[] = [
            'id' => (int) $fila['id'],
            'modo' => (string) $fila['modo'],
            'emociones' => is_array($filtros['emociones'] ?? null) ? array_values($filtros['emociones']) : [],
            'temas' => is_array($filtros['temas'] ?? null) ? array_values($filtros['temas']) : [],
            'estado' => $estado,
            'ronda' => (int) $fila['ronda'],
            'total_sorteo' => (int) $fila['total_sorteo'],
            'version' => (int) $fila['version'],
            'linea' => (bool) $fila['linea'],
            'bingo' => $estado === 'finished' && $marcadas === TAMANO_CARTON,
            'marcadas_total' => $marcadas,
            'creado_en' => (string) $fila['creado_en'],
            'actualizado_en' => (string) $fila['actualizado_en'],
        ];
    }

    return $resultado;
}

/**
 * Lee una partida completa verificando estrictamente que pertenece al usuario.
 * Si no existe o pertenece a otra cuenta, responde 404.
 *
 * @return array<string, mixed>
 */
function leer_partida(int $usuarioId, int $partidaId): array
{
    $pdo = conexion_db();

    $stmt = $pdo->prepare(
        'SELECT * FROM partidas WHERE id = :id AND usuario_id = :uid LIMIT 1'
    );
    $stmt->execute([
        ':id' => $partidaId,
        ':uid' => $usuarioId,
    ]);
    $partida = $stmt->fetch();

    if (!$partida) {
        throw new ErrorApi(
            404,
            'game_not_found',
            'La partida solicitada no existe'
        );
    }

    $stmtCanciones = $pdo->prepare(
        'SELECT * FROM partida_canciones WHERE partida_id = :pid ORDER BY posicion_sorteo ASC'
    );
    $stmtCanciones->execute([':pid' => $partidaId]);
    $canciones = $stmtCanciones->fetchAll();

    return formatear_partida_completa($partida, $canciones);
}

/**
 * Avanza una ronda en el sorteo verificando propietario, estado activo y control optimista de versión.
 *
 * @return array<string, mixed>
 */
function avanzar_sorteo(int $usuarioId, int $partidaId, int $versionEsperada): array
{
    $pdo = conexion_db();

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'SELECT * FROM partidas WHERE id = :id AND usuario_id = :uid FOR UPDATE'
        );
        $stmt->execute([
            ':id' => $partidaId,
            ':uid' => $usuarioId,
        ]);
        $partida = $stmt->fetch();

        if (!$partida) {
            $pdo->rollBack();
            throw new ErrorApi(404, 'game_not_found', 'La partida solicitada no existe');
        }

        if ((int) $partida['version'] !== $versionEsperada) {
            $pdo->rollBack();
            throw new ErrorApi(
                409,
                'version_conflict',
                'La versión de la partida está desactualizada. Se recargará el estado actual.'
            );
        }

        if ((string) $partida['estado'] !== 'active') {
            $pdo->rollBack();
            throw new ErrorApi(
                409,
                'game_finished',
                'La partida ya ha finalizado y no se puede avanzar el sorteo'
            );
        }

        if ((int) $partida['ronda'] >= (int) $partida['total_sorteo']) {
            $pdo->rollBack();
            throw new ErrorApi(
                409,
                'draw_exhausted',
                'Ya han salido todas las canciones del sorteo'
            );
        }

        $upd = $pdo->prepare(
            'UPDATE partidas
             SET ronda = ronda + 1, version = version + 1
             WHERE id = :id AND usuario_id = :uid AND version = :version'
        );
        $upd->execute([
            ':id' => $partidaId,
            ':uid' => $usuarioId,
            ':version' => $versionEsperada,
        ]);

        $pdo->commit();
    } catch (ErrorApi $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[partidas:avanzar] ' . $e->getMessage());
        throw new ErrorApi(500, 'database_error', 'No se pudo avanzar el sorteo');
    }

    return leer_partida($usuarioId, $partidaId);
}

/**
 * Marca una casilla del cartón verificando propietario, versión y reglas de juego.php.
 * Recalcula línea y bingo en el servidor e incrementa version.
 *
 * @return array<string, mixed>
 */
function marcar_casilla(int $usuarioId, int $partidaId, int $posicionCarton, int $versionEsperada): array
{
    $pdo = conexion_db();

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'SELECT * FROM partidas WHERE id = :id AND usuario_id = :uid FOR UPDATE'
        );
        $stmt->execute([
            ':id' => $partidaId,
            ':uid' => $usuarioId,
        ]);
        $partida = $stmt->fetch();

        if (!$partida) {
            $pdo->rollBack();
            throw new ErrorApi(404, 'game_not_found', 'La partida solicitada no existe');
        }

        if ((int) $partida['version'] !== $versionEsperada) {
            $pdo->rollBack();
            throw new ErrorApi(
                409,
                'version_conflict',
                'La versión de la partida está desactualizada. Se recargará el estado actual.'
            );
        }

        $stmtCelda = $pdo->prepare(
            'SELECT * FROM partida_canciones
             WHERE partida_id = :pid AND posicion_carton = :pos
             FOR UPDATE'
        );
        $stmtCelda->execute([
            ':pid' => $partidaId,
            ':pos' => $posicionCarton,
        ]);
        $celda = $stmtCelda->fetch();

        validar_marca(
            [
                'estado' => (string) $partida['estado'],
                'ronda' => (int) $partida['ronda'],
            ],
            $celda ?: null
        );

        $updCelda = $pdo->prepare(
            'UPDATE partida_canciones SET marcada = 1 WHERE id = :cid'
        );
        $updCelda->execute([':cid' => (int) $celda['id']]);

        $stmtMarcadas = $pdo->prepare(
            'SELECT posicion_carton FROM partida_canciones
             WHERE partida_id = :pid AND posicion_carton IS NOT NULL AND marcada = 1'
        );
        $stmtMarcadas->execute([':pid' => $partidaId]);
        $posicionesMarcadas = array_map('intval', $stmtMarcadas->fetchAll(PDO::FETCH_COLUMN));

        $premios = evaluar_premios($posicionesMarcadas);

        $updPartida = $pdo->prepare(
            'UPDATE partidas
             SET linea = :linea, estado = :estado, version = version + 1
             WHERE id = :id AND usuario_id = :uid AND version = :version'
        );
        $updPartida->execute([
            ':linea' => $premios['linea'] ? 1 : 0,
            ':estado' => $premios['estado'],
            ':id' => $partidaId,
            ':uid' => $usuarioId,
            ':version' => $versionEsperada,
        ]);

        $pdo->commit();
    } catch (ErrorApi $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[partidas:marcar] ' . $e->getMessage());
        throw new ErrorApi(500, 'database_error', 'No se pudo marcar la casilla');
    }

    return leer_partida($usuarioId, $partidaId);
}
