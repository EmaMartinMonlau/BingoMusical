<?php
declare(strict_types=1);

function obtenerCancionesSupabase(): array
{
    $url = getenv('SUPABASE_URL');
    $clave = getenv('SUPABASE_PUBLISHABLE_KEY');

    if (!$url || !$clave) {
        throw new ErrorApi(
            500,
            'supabase_config_error',
            'Configuracion de Supabase incompleta'
        );
    }

    $endpoint = rtrim($url, '/') .
        '/rest/v1/canciones' .
        '?select=id,title,artist,audio_path,theme_slug,emotion_slug' .
        '&active=eq.true' .
        '&order=id.asc';

    $curl = curl_init($endpoint);

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'apikey: ' . $clave,
            'Authorization: Bearer ' . $clave,
            'Accept: application/json'
        ],
        CURLOPT_TIMEOUT => 15
    ]);

    $respuesta = curl_exec($curl);
    $errorCurl = curl_error($curl);
    $codigoHttp = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    curl_close($curl);

    if ($respuesta === false) {
        error_log('[supabase] ' . $errorCurl);

        throw new ErrorApi(
            502,
            'supabase_connection_error',
            'No se pudo conectar con Supabase'
        );
    }

    if ($codigoHttp < 200 || $codigoHttp >= 300) {
        error_log('[supabase] HTTP ' . $codigoHttp . ': ' . $respuesta);

        throw new ErrorApi(
            502,
            'supabase_request_error',
            'Supabase no pudo proporcionar el catalogo'
        );
    }

    $canciones = json_decode($respuesta, true);

    if (!is_array($canciones)) {
        throw new ErrorApi(
            502,
            'supabase_invalid_response',
            'Respuesta no valida de Supabase'
        );
    }

    return $canciones;
}
