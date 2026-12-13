<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');

    $usuario = exigir_sesion();
    exigir_csrf();

    $entrada = leer_json();
    $resultado = crear_partida($usuario['id'], $entrada);

    $status = $resultado['creada'] ? 201 : 200;
    responder_json($resultado['partida'], $status);
});
