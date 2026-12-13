<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('GET');

    $usuario = exigir_sesion();
    $partidaId = validar_entero_positivo($_GET['id'] ?? null, 'id');

    $partida = leer_partida($usuario['id'], $partidaId);

    responder_json($partida, 200);
});
