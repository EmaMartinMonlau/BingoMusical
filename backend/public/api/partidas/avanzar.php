<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');

    $usuario = exigir_sesion();
    exigir_csrf();

    $entrada = leer_json();
    $partidaId = validar_entero_positivo($entrada['partida_id'] ?? $entrada['id'] ?? null, 'partida_id');
    $version = validar_entero_positivo($entrada['version'] ?? null, 'version');

    $partida = avanzar_sorteo($usuario['id'], $partidaId, $version);

    responder_json($partida, 200);
});
