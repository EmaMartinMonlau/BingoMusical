<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/bootstrap.php';

iniciar_sesion();

function escapar(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

function nombre_emocion(string $slug): string
{
    return EMOCIONES[$slug][0] ?? $slug;
}

function color_emocion(string $slug): string
{
    return EMOCIONES[$slug][1] ?? '#24476b';
}

function nombre_tema(string $slug): string
{
    return TEMAS[$slug] ?? $slug;
}

function generar_uuid_v4(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    $hex = bin2hex($bytes);
    return sprintf(
        '%s-%s-%s-%s-%s',
        substr($hex, 0, 8),
        substr($hex, 8, 4),
        substr($hex, 12, 4),
        substr($hex, 16, 4),
        substr($hex, 20, 12)
    );
}

$mensajeOk = '';
$mensajeError = '';
$usuario = obtener_usuario_sesion();
$csrfToken = obtener_csrf_token();

$partidaActual = null;
$partidaIdSolicitada = null;

if (isset($_GET['id']) && is_string($_GET['id']) && ctype_digit($_GET['id'])) {
    $partidaIdSolicitada = (int) $_GET['id'];
}

// Procesamiento de acciones POST (todas protegidas por CSRF y usando las mismas funciones que la API).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = (string) ($_POST['accion'] ?? '');

    try {
        exigir_csrf((string) ($_POST['csrf_token'] ?? ''));

        if ($accion === 'register') {
            $nuevo = registrar_usuario(
                $_POST['email'] ?? '',
                $_POST['alias'] ?? '',
                $_POST['password'] ?? ''
            );
            $mensajeOk = 'Cuenta creada para ' . $nuevo['alias'] . '. Ya puedes iniciar sesión.';
        } elseif ($accion === 'login') {
            $res = iniciar_sesion_usuario(
                $_POST['email'] ?? '',
                $_POST['password'] ?? ''
            );
            $usuario = $res['usuario'];
            $csrfToken = $res['csrf_token'];
            $mensajeOk = 'Sesión iniciada como ' . $usuario['alias'] . '.';
        } elseif ($accion === 'logout') {
            exigir_sesion();
            cerrar_sesion_usuario();
            iniciar_sesion();
            $usuario = null;
            $csrfToken = obtener_csrf_token();
            $partidaIdSolicitada = null;
            $mensajeOk = 'Has cerrado sesión correctamente.';
        } elseif ($accion === 'crear_partida') {
            $u = exigir_sesion();
            $modo = (string) ($_POST['modo'] ?? 'simple');
            $emo1 = (string) ($_POST['emocion_1'] ?? '');
            $emo2 = (string) ($_POST['emocion_2'] ?? '');
            $emocionesElegidas = $modo === 'mix' ? [$emo1, $emo2] : [$emo1];
            $temasElegidos = isset($_POST['temas']) && is_array($_POST['temas'])
                ? array_values($_POST['temas'])
                : [];
            $requestId = (string) ($_POST['request_id'] ?? generar_uuid_v4());

            $res = crear_partida($u['id'], [
                'modo' => $modo,
                'emociones' => $emocionesElegidas,
                'temas' => $temasElegidos,
                'request_id' => $requestId,
            ]);
            $partidaActual = $res['partida'];
            $partidaIdSolicitada = $partidaActual['id'];
            $mensajeOk = 'Partida #' . $partidaActual['id'] . ' creada correctamente.';
        } elseif ($accion === 'avanzar') {
            $u = exigir_sesion();
            $pid = validar_entero_positivo($_POST['partida_id'] ?? null, 'partida_id');
            $version = validar_entero_positivo($_POST['version'] ?? null, 'version');
            $partidaIdSolicitada = $pid;
            $partidaActual = avanzar_sorteo($u['id'], $pid, $version);
            $mensajeOk = 'Sorteo avanzado a la ronda ' . $partidaActual['ronda'] . ' de ' . $partidaActual['total_sorteo'] . '.';
        } elseif ($accion === 'marcar') {
            $u = exigir_sesion();
            $pid = validar_entero_positivo($_POST['partida_id'] ?? null, 'partida_id');
            $pos = validar_posicion_carton($_POST['posicion_carton'] ?? null);
            $version = validar_entero_positivo($_POST['version'] ?? null, 'version');
            $partidaIdSolicitada = $pid;
            $partidaActual = marcar_casilla($u['id'], $pid, $pos, $version);
            if ($partidaActual['bingo']) {
                $mensajeOk = '¡BINGO! Has completado las 9 casillas del cartón.';
            } elseif ($partidaActual['linea']) {
                $mensajeOk = 'Casilla marcada. ¡Has conseguido LÍNEA!';
            } else {
                $mensajeOk = 'Casilla marcada correctamente.';
            }
        } else {
            $mensajeError = 'Acción no reconocida.';
        }
    } catch (ErrorApi $e) {
        $mensajeError = $e->getMessage();
    } catch (Throwable $e) {
        error_log('[php:carton] ' . $e->getMessage());
        $mensajeError = 'Ha ocurrido un error inesperado al procesar la acción.';
    }
}

$catalogo = [];
$errorCatalogo = '';
$resumenEmociones = [];
$historial = [];

if ($usuario !== null) {
    try {
        $catalogo = obtenerCancionesSupabase();
        $resumenEmociones = resumen_disponibilidad_emociones($catalogo, []);
    } catch (ErrorApi $e) {
        $errorCatalogo = $e->getMessage();
        foreach (EMOCIONES as $slug => [$nombre, $color]) {
            $resumenEmociones[$slug] = [
                'nombre' => $nombre,
                'color' => $color,
                'disponibles' => 0,
                'simple' => false,
                'mix_primera' => false,
                'mix_segunda' => false,
            ];
        }
    }

    try {
        $historial = listar_partidas($usuario['id']);
    } catch (ErrorApi $e) {
        $mensajeError = $mensajeError ?: $e->getMessage();
    }

    if ($partidaActual === null && $partidaIdSolicitada !== null) {
        try {
            $partidaActual = leer_partida($usuario['id'], $partidaIdSolicitada);
        } catch (ErrorApi $e) {
            $mensajeError = $mensajeError ?: $e->getMessage();
        }
    }
}

// Colores dinámicos según la emoción (o emociones en modo mix) de la partida activa.
$colorPrimario = '#24476b';
$colorSecundario = '#24476b';
if ($partidaActual !== null && !empty($partidaActual['emociones'])) {
    $colorPrimario = color_emocion((string) $partidaActual['emociones'][0]);
    $colorSecundario = isset($partidaActual['emociones'][1])
        ? color_emocion((string) $partidaActual['emociones'][1])
        : $colorPrimario;
}

$requestIdNuevo = generar_uuid_v4();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bingo musical · Vista PHP/HTML</title>
    <style>
        :root {
            --emo-1: <?= escapar($colorPrimario) ?>;
            --emo-2: <?= escapar($colorSecundario) ?>;
            --bg: #f4f6fa;
            --card: #ffffff;
            --text: #1c2836;
            --muted: #526273;
            --border: #d5dce5;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.45;
        }
        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible {
            outline: 3px solid #111827;
            outline-offset: 2px;
        }
        .barra {
            background: linear-gradient(90deg, var(--emo-1), var(--emo-2));
            color: #fff;
            padding: 16px 20px;
        }
        .barra-interior {
            max-width: 1000px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .barra h1 {
            margin: 0;
            font-size: 1.4rem;
        }
        .barra-usuario {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        main {
            max-width: 1000px;
            margin: 24px auto;
            padding: 0 16px 40px;
            display: grid;
            gap: 20px;
        }
        .panel {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
        }
        .panel h2 {
            margin-top: 0;
            color: var(--text);
        }
        .alerta {
            padding: 12px 16px;
            border-radius: 8px;
            font-weight: 600;
        }
        .alerta-ok {
            background: #e6f6ee;
            border: 1px solid #2d8a56;
            color: #165232;
        }
        .alerta-error {
            background: #fdecec;
            border: 1px solid #c74440;
            color: #7c1e1b;
        }
        .grid-auth {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }
        form.vertical {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        label {
            font-weight: 600;
            font-size: 0.92rem;
        }
        input[type="text"], input[type="email"], input[type="password"], select {
            width: 100%;
            padding: 9px 10px;
            border: 1px solid #b9c5d4;
            border-radius: 8px;
            font-size: 0.95rem;
        }
        .temas-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            padding: 6px 0;
        }
        .temas-grid label {
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        button, .btn-link {
            display: inline-block;
            padding: 9px 14px;
            border: none;
            border-radius: 8px;
            background: var(--emo-1);
            color: #fff;
            font-weight: 600;
            font-size: 0.92rem;
            cursor: pointer;
            text-decoration: none;
        }
        button.secundario, .btn-link.secundario {
            background: #e9eef5;
            color: #1c2836;
        }
        button:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }
        .etiquetas {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 10px 0 14px;
        }
        .etiqueta {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
            background: #eef2f7;
            color: #1c2836;
        }
        .etiqueta-premio {
            background: #e6f6ee;
            border: 1px solid #2d8a56;
            color: #145232;
        }
        .etiqueta-emocion {
            color: #fff;
        }
        .sorteo-caja {
            border: 2px solid var(--emo-1);
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 16px;
            background: #fafcff;
        }
        .carton {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-top: 14px;
        }
        .casilla {
            background: #fff;
            border: 2px solid var(--border);
            border-top-width: 6px;
            border-radius: 10px;
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            justify-content: space-between;
        }
        .casilla.marcada {
            background: #eaf7f2;
            border-color: #2c8f7d;
        }
        .casilla.disponible {
            border-color: var(--emo-1);
        }
        .casilla h3 {
            margin: 0;
            font-size: 1rem;
        }
        .casilla .artista {
            margin: 0;
            color: var(--muted);
            font-size: 0.88rem;
        }
        .casilla audio, .sorteo-caja audio {
            width: 100%;
            max-width: 100%;
        }
        .estado-texto {
            font-size: 0.82rem;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 6px;
            background: #eef2f7;
            align-self: flex-start;
        }
        .casilla.marcada .estado-texto {
            background: #d2f0e6;
            color: #0e5a4d;
        }
        .lista-sorteo {
            margin: 12px 0 0;
            padding-left: 20px;
            font-size: 0.9rem;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.92rem;
        }
        th, td {
            padding: 10px 8px;
            border-bottom: 1px solid var(--border);
            text-align: left;
        }
        @media (max-width: 700px) {
            .carton {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 460px) {
            .carton {
                grid-template-columns: 1fr;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            * {
                animation: none !important;
                transition: none !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
</head>
<body>
    <header class="barra">
        <div class="barra-interior">
            <h1>Bingo musical · Vista PHP/HTML</h1>
            <div class="barra-usuario">
                <?php if ($usuario !== null): ?>
                    <span>Conectado como <strong><?= escapar($usuario['alias']) ?></strong> (<?= escapar($usuario['email']) ?>)</span>
                    <form method="post" action="/php/carton.php" style="margin:0;">
                        <input type="hidden" name="accion" value="logout">
                        <input type="hidden" name="csrf_token" value="<?= escapar($csrfToken) ?>">
                        <button type="submit" class="secundario">Cerrar sesión</button>
                    </form>
                <?php else: ?>
                    <span>Sin sesión iniciada</span>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main>
        <?php if ($mensajeOk !== ''): ?>
            <div class="alerta alerta-ok" role="status"><?= escapar($mensajeOk) ?></div>
        <?php endif; ?>

        <?php if ($mensajeError !== ''): ?>
            <div class="alerta alerta-error" role="alert"><?= escapar($mensajeError) ?></div>
        <?php endif; ?>

        <?php if ($errorCatalogo !== ''): ?>
            <div class="alerta alerta-error" role="alert">Catálogo: <?= escapar($errorCatalogo) ?></div>
        <?php endif; ?>

        <?php if ($usuario === null): ?>
            <section class="grid-auth">
                <div class="panel">
                    <h2>Iniciar sesión</h2>
                    <form method="post" action="/php/carton.php" class="vertical">
                        <input type="hidden" name="accion" value="login">
                        <input type="hidden" name="csrf_token" value="<?= escapar($csrfToken) ?>">
                        <div>
                            <label for="login-email">Correo electrónico</label>
                            <input id="login-email" name="email" type="email" required autocomplete="email">
                        </div>
                        <div>
                            <label for="login-pass">Contraseña</label>
                            <input id="login-pass" name="password" type="password" required autocomplete="current-password">
                        </div>
                        <button type="submit">Entrar</button>
                    </form>
                </div>

                <div class="panel">
                    <h2>Crear cuenta</h2>
                    <form method="post" action="/php/carton.php" class="vertical">
                        <input type="hidden" name="accion" value="register">
                        <input type="hidden" name="csrf_token" value="<?= escapar($csrfToken) ?>">
                        <div>
                            <label for="reg-alias">Alias</label>
                            <input id="reg-alias" name="alias" type="text" required minlength="2" maxlength="30">
                        </div>
                        <div>
                            <label for="reg-email">Correo electrónico</label>
                            <input id="reg-email" name="email" type="email" required autocomplete="email">
                        </div>
                        <div>
                            <label for="reg-pass">Contraseña (mín. 8 caracteres)</label>
                            <input id="reg-pass" name="password" type="password" required minlength="8" autocomplete="new-password">
                        </div>
                        <button type="submit">Registrarse</button>
                    </form>
                </div>
            </section>
        <?php else: ?>

            <?php if ($partidaActual !== null): ?>
                <section class="panel" aria-label="Partida en curso">
                    <h2>Partida #<?= (int) $partidaActual['id'] ?></h2>

                    <div class="etiquetas">
                        <span class="etiqueta">
                            Modo: <?= $partidaActual['modo'] === 'mix' ? 'Mix (5 + 4)' : 'Simple (9)' ?>
                        </span>
                        <?php foreach ($partidaActual['emociones'] as $indiceEmo => $slugEmo): ?>
                            <span
                                class="etiqueta etiqueta-emocion"
                                style="background: <?= escapar(color_emocion((string) $slugEmo)) ?>;"
                            >
                                Emoción <?= $indiceEmo + 1 ?>: <?= escapar(nombre_emocion((string) $slugEmo)) ?>
                            </span>
                        <?php endforeach; ?>
                        <span class="etiqueta">
                            Estado: <?= $partidaActual['estado'] === 'finished' ? 'Finalizada' : 'Activa' ?>
                        </span>
                        <span class="etiqueta">
                            Ronda: <?= (int) $partidaActual['ronda'] ?> / <?= (int) $partidaActual['total_sorteo'] ?>
                        </span>
                        <span class="etiqueta">
                            Marcadas: <?= (int) $partidaActual['marcadas_total'] ?> / 9
                        </span>
                        <span class="etiqueta">
                            Versión: <?= (int) $partidaActual['version'] ?>
                        </span>
                        <?php if ($partidaActual['linea']): ?>
                            <span class="etiqueta etiqueta-premio" role="status">Premio: ¡LÍNEA!</span>
                        <?php endif; ?>
                        <?php if ($partidaActual['bingo']): ?>
                            <span class="etiqueta etiqueta-premio" role="status">Premio: ¡BINGO!</span>
                        <?php endif; ?>
                    </div>

                    <div class="sorteo-caja">
                        <h3>Sorteo musical</h3>
                        <?php if ($partidaActual['cancion_actual'] !== null): ?>
                            <?php $actual = $partidaActual['cancion_actual']; ?>
                            <p>
                                <strong>Canción #<?= (int) $actual['posicion_sorteo'] ?>:</strong>
                                <?= escapar($actual['title']) ?> — <?= escapar($actual['artist']) ?>
                                (<?= escapar(nombre_emocion($actual['emotion_slug'])) ?> · <?= escapar(nombre_tema($actual['theme_slug'])) ?>)
                            </p>
                            <audio controls preload="metadata" src="<?= escapar($actual['audio_path']) ?>">
                                Tu navegador no admite audio.
                            </audio>
                        <?php else: ?>
                            <p>Todavía no ha salido ninguna canción. Pulsa «Sacar siguiente canción» para iniciar el sorteo.</p>
                        <?php endif; ?>

                        <div style="margin-top: 12px;">
                            <form method="post" action="/php/carton.php?id=<?= (int) $partidaActual['id'] ?>" style="display:inline;">
                                <input type="hidden" name="accion" value="avanzar">
                                <input type="hidden" name="csrf_token" value="<?= escapar($csrfToken) ?>">
                                <input type="hidden" name="partida_id" value="<?= (int) $partidaActual['id'] ?>">
                                <input type="hidden" name="version" value="<?= (int) $partidaActual['version'] ?>">
                                <button type="submit" <?= $partidaActual['puede_avanzar'] ? '' : 'disabled' ?>>
                                    <?= $partidaActual['puede_avanzar'] ? 'Sacar siguiente canción' : 'Sorteo finalizado' ?>
                                </button>
                            </form>
                        </div>

                        <?php if (!empty($partidaActual['sorteo_salidas'])): ?>
                            <details style="margin-top: 12px;">
                                <summary>Canciones que ya han salido (<?= count($partidaActual['sorteo_salidas']) ?>)</summary>
                                <ol class="lista-sorteo">
                                    <?php foreach ($partidaActual['sorteo_salidas'] as $salida): ?>
                                        <li>
                                            <?= escapar($salida['title']) ?> — <?= escapar($salida['artist']) ?>
                                            (<?= $salida['en_carton'] ? 'En tu cartón' : 'Fuera de cartón' ?>)
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            </details>
                        <?php endif; ?>
                    </div>

                    <h3>Tu cartón 3 × 3</h3>
                    <div class="carton">
                        <?php foreach ($partidaActual['carton'] as $celda): ?>
                            <?php
                            $emoColor = color_emocion($celda['emotion_slug']);
                            $clases = 'casilla';
                            if ($celda['marcada']) {
                                $clases .= ' marcada';
                                $textoEstado = 'Estado: Marcada';
                            } elseif ($celda['ha_salido']) {
                                $clases .= ' disponible';
                                $textoEstado = 'Estado: Ha salido en ronda ' . (int) $celda['posicion_sorteo'];
                            } else {
                                $textoEstado = 'Estado: Pendiente de sorteo';
                            }
                            ?>
                            <article class="<?= escapar($clases) ?>" style="border-top-color: <?= escapar($emoColor) ?>;">
                                <div>
                                    <span class="estado-texto"><?= escapar($textoEstado) ?></span>
                                    <h3><?= escapar($celda['title']) ?></h3>
                                    <p class="artista"><?= escapar($celda['artist']) ?></p>
                                    <p class="artista">
                                        <?= escapar(nombre_emocion($celda['emotion_slug'])) ?> · <?= escapar(nombre_tema($celda['theme_slug'])) ?>
                                    </p>
                                </div>

                                <audio controls preload="metadata" src="<?= escapar($celda['audio_path']) ?>">
                                    Tu navegador no admite audio.
                                </audio>

                                <?php if ($celda['marcada']): ?>
                                    <button type="button" disabled>Casilla marcada</button>
                                <?php elseif ($partidaActual['estado'] !== 'active'): ?>
                                    <button type="button" disabled>Partida finalizada</button>
                                <?php else: ?>
                                    <form method="post" action="/php/carton.php?id=<?= (int) $partidaActual['id'] ?>" style="margin:0;">
                                        <input type="hidden" name="accion" value="marcar">
                                        <input type="hidden" name="csrf_token" value="<?= escapar($csrfToken) ?>">
                                        <input type="hidden" name="partida_id" value="<?= (int) $partidaActual['id'] ?>">
                                        <input type="hidden" name="posicion_carton" value="<?= (int) $celda['posicion_carton'] ?>">
                                        <input type="hidden" name="version" value="<?= (int) $partidaActual['version'] ?>">
                                        <button type="submit">Marcar casilla</button>
                                    </form>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <section class="panel" aria-label="Nueva partida">
                <h2>Crear nueva partida</h2>
                <form method="post" action="/php/carton.php" class="vertical" id="form-nueva-partida">
                    <input type="hidden" name="accion" value="crear_partida">
                    <input type="hidden" name="csrf_token" value="<?= escapar($csrfToken) ?>">
                    <input type="hidden" name="request_id" value="<?= escapar($requestIdNuevo) ?>">

                    <div>
                        <label for="modo">Modo de juego</label>
                        <select id="modo" name="modo">
                            <option value="simple">Simple (1 emoción, 9 canciones)</option>
                            <option value="mix">Mix (2 emociones distintas, 5 + 4 canciones)</option>
                        </select>
                    </div>

                    <div>
                        <label for="emocion_1">Emoción principal</label>
                        <select id="emocion_1" name="emocion_1">
                            <?php foreach ($resumenEmociones as $slug => $info): ?>
                                <option
                                    value="<?= escapar($slug) ?>"
                                    data-disponibles="<?= (int) $info['disponibles'] ?>"
                                    <?= $info['disponibles'] < MIX_PRIMERA_EMOCION ? 'disabled' : '' ?>
                                    <?= $slug === 'euforia' ? 'selected' : '' ?>
                                >
                                    <?= escapar($info['nombre']) ?> (<?= (int) $info['disponibles'] ?> canciones<?= $info['simple'] ? '' : ($info['mix_primera'] ? ' · solo mix' : ' · no disponible') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="grupo-emocion-2" style="display:none;">
                        <label for="emocion_2">Segunda emoción (modo mix, 4 canciones)</label>
                        <select id="emocion_2" name="emocion_2">
                            <?php foreach ($resumenEmociones as $slug => $info): ?>
                                <option
                                    value="<?= escapar($slug) ?>"
                                    data-disponibles="<?= (int) $info['disponibles'] ?>"
                                    <?= !$info['mix_segunda'] ? 'disabled' : '' ?>
                                    <?= $slug === 'melancolia' ? 'selected' : '' ?>
                                >
                                    <?= escapar($info['nombre']) ?> (<?= (int) $info['disponibles'] ?> canciones<?= $info['mix_segunda'] ? '' : ' · no disponible' ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <fieldset style="border:1px solid var(--border); border-radius:8px; padding:10px 12px;">
                        <legend><strong>Temas opcionales</strong> (si no marcas ninguno se incluyen todos)</legend>
                        <div class="temas-grid">
                            <?php foreach (TEMAS as $slugTema => $nombreTema): ?>
                                <label>
                                    <input type="checkbox" name="temas[]" value="<?= escapar($slugTema) ?>">
                                    <?= escapar($nombreTema) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <div>
                        <button type="submit">Crear partida</button>
                    </div>
                </form>
            </section>

            <section class="panel" aria-label="Historial de partidas">
                <h2>Historial de tus partidas (<?= count($historial) ?>)</h2>
                <?php if ($historial === []): ?>
                    <p>Todavía no has creado ninguna partida.</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Modo y emociones</th>
                                <th>Estado</th>
                                <th>Ronda</th>
                                <th>Marcadas</th>
                                <th>Premios</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historial as $item): ?>
                                <tr>
                                    <td>#<?= (int) $item['id'] ?></td>
                                    <td>
                                        <?= $item['modo'] === 'mix' ? 'Mix' : 'Simple' ?>:
                                        <?= escapar(implode(' + ', array_map('nombre_emocion', $item['emociones']))) ?>
                                    </td>
                                    <td><?= $item['estado'] === 'finished' ? 'Finalizada' : 'Activa' ?></td>
                                    <td><?= (int) $item['ronda'] ?> / <?= (int) $item['total_sorteo'] ?></td>
                                    <td><?= (int) $item['marcadas_total'] ?> / 9</td>
                                    <td>
                                        <?php if ($item['bingo']): ?>
                                            BINGO
                                        <?php elseif ($item['linea']): ?>
                                            Línea
                                        <?php else: ?>
                                            Sin premio aún
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a class="btn-link secundario" href="/php/carton.php?id=<?= (int) $item['id'] ?>">
                                            Abrir
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>

    <script>
        (function () {
            const modoEl = document.getElementById('modo');
            const emo1El = document.getElementById('emocion_1');
            const grupo2El = document.getElementById('grupo-emocion-2');
            if (!modoEl || !emo1El || !grupo2El) return;

            function actualizarSelector() {
                const esMix = modoEl.value === 'mix';
                grupo2El.style.display = esMix ? 'block' : 'none';
                const minimo1 = esMix ? 5 : 9;
                for (const opt of emo1El.options) {
                    const disp = Number(opt.dataset.disponibles || '0');
                    opt.disabled = disp < minimo1;
                }
                if (emo1El.selectedOptions[0] && emo1El.selectedOptions[0].disabled) {
                    const primeraValida = Array.from(emo1El.options).find(o => !o.disabled);
                    if (primeraValida) emo1El.value = primeraValida.value;
                }
            }

            modoEl.addEventListener('change', actualizarSelector);
            actualizarSelector();

            // Pausa otros reproductores al reproducir uno nuevo.
            document.addEventListener('play', function (ev) {
                if (ev.target && ev.target.tagName === 'AUDIO') {
                    document.querySelectorAll('audio').forEach(function (a) {
                        if (a !== ev.target) a.pause();
                    });
                }
            }, true);
        })();
    </script>
</body>
</html>
