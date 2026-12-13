<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');

    $usuario = exigir_sesion();
    exigir_csrf();

    $entrada = leer_json();
    $partidaId = validar_entero_positivo($entrada['partida_id'] ?? $entrada['id'] ?? null, 'partida_id');
    $posicion = validar_posicion_carton($entrada['posicion_carton'] ?? $entrada['posicion'] ?? null);
    $version = validar_entero_positivo($entrada['version'] ?? null, 'version');

    $partida = marcar_casilla($usuario['id'], $partidaId, $posicion, $version);

    responder_json($partida, 200);
});
