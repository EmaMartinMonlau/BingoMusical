<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    // 1. Solo admite POST.
    exigir_metodo('POST');

    // 2. Leemos y validamos los filtros (simple o mix, emociones y temas).
    $entrada = leer_json();
    $filtros = validar_filtros_partida($entrada);

    // 3. Consultamos el catálogo real (no escribe datos en BD).
    $catalogo = obtenerCancionesSupabase();

    // 4. Evaluamos disponibilidad real según las reglas del juego.
    $evaluacion = evaluar_disponibilidad(
        $catalogo,
        $filtros['modo'],
        $filtros['emociones'],
        $filtros['temas']
    );

    if (!$evaluacion['disponible']) {
        throw new ErrorApi(
            422,
            'insufficient_songs',
            $evaluacion['motivo'] ?? 'No hay canciones suficientes para esta selección'
        );
    }

    // 5. Respondemos manteniendo compatibilidad con ambos contratos (simple y mix).
    responder_json([
        'modo' => $filtros['modo'],
        'emociones' => $filtros['emociones'],
        'temas' => $filtros['temas'],
        'emotion' => $filtros['emociones'][0],
        'themes' => $filtros['temas'],
        'disponible' => true,
        'total_elegibles' => $evaluacion['total_elegibles'],
        'detalle' => $evaluacion['detalle'],
    ]);
});
