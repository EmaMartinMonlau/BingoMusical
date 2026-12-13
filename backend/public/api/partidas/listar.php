<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('GET');

    $usuario = exigir_sesion();
    $partidas = listar_partidas($usuario['id']);

    responder_json($partidas, 200);
});
