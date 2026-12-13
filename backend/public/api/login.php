<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');

    $entrada = leer_json();

    $resultado = iniciar_sesion_usuario(
        $entrada['email'] ?? '',
        $entrada['password'] ?? ''
    );

    responder_json($resultado, 200);
});
