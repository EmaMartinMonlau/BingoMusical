<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');

    $entrada = leer_json();

    $usuario = registrar_usuario(
        $entrada['email'] ?? '',
        $entrada['alias'] ?? '',
        $entrada['password'] ?? ''
    );

    responder_json([
        'usuario' => $usuario,
    ], 201);
});
