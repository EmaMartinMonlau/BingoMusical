<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {

    exigir_metodo('GET');

    $canciones = obtenerCancionesSupabase();

    responder_json($canciones);

});
