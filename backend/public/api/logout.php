<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');

    exigir_sesion();
    exigir_csrf();

    cerrar_sesion_usuario();

    responder_json([
        'cerrada' => true,
    ]);
});
