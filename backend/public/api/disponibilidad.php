<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {

    // 1. Comprobamos que la petición sea POST.
    exigir_metodo('POST');

    // 2. Leemos el JSON recibido.
    $entrada = leer_json();

    // 3. Validamos la emoción.
    $emocion = $entrada['emotion'] ?? null;

    if (!es_emocion_valida($emocion)) {
        throw new ErrorApi(
            422,
            'invalid_emotion',
            'La emoción seleccionada no es válida'
        );
    }

    // 4. Validamos los temas.
    $temas = $entrada['themes'] ?? [];

    if (!is_array($temas) || !array_is_list($temas)) {
        throw new ErrorApi(
            422,
            'invalid_themes',
            'Los temas deben ser una lista'
        );
    }

    foreach ($temas as $tema) {
        if (!es_tema_valido($tema)) {
            throw new ErrorApi(
                422,
                'invalid_themes',
                'Uno de los temas no es válido'
            );
        }
    }

    // 5. Respondemos correctamente.
    responder_json([
        'emotion' => $emocion,
        'themes' => array_values(array_unique($temas))
    ]);
});
