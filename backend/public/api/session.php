<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('GET');

    $usuario = obtener_usuario_sesion();

    if ($usuario === null) {
        responder_json([
            'autenticado' => false,
            'usuario' => null,
            'csrf_token' => null,
        ]);
    }

    responder_json([
        'autenticado' => true,
        'usuario' => $usuario,
        'csrf_token' => obtener_csrf_token(),
    ]);
});
