<?php
// Indicamos que la respuesta será JSON.
header('Content-Type: application/json; charset=utf-8');

// Comprobamos el método HTTP utilizado.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {

    http_response_code(405);

    header('Allow: GET');

    echo json_encode([
        'ok' => false,
        'error' => [
            'code' => 'method_not_allowed',
            'message' => 'Solo se permite el método GET'
        ]
    ]);

    exit;
}

// Incluimos el archivo que contiene las canciones.
require_once __DIR__ . '/../../lib/canciones_prueba.php';

// Obtenemos las canciones.
$canciones = obtenerCancionesPrueba();

// Construimos la respuesta.
$respuesta = [
    'ok' => true,
    'data' => $canciones
];

// Convertimos el array PHP a JSON.
echo json_encode(
    $respuesta,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);

