<?php
declare(strict_types=1);

function conexion_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST');
    $nombre = getenv('DB_NAME');
    $usuario = getenv('DB_USER');
    $password = getenv('DB_PASSWORD');

    if (
        !$host ||
        !$nombre ||
        !$usuario ||
        $password === false
    ) {
        throw new ErrorApi(
            500,
            'database_config_error',
            'Configuracion de base de datos incompleta'
        );
    }

    $dsn = "mysql:host=$host;dbname=$nombre;charset=utf8mb4";

    try {
        $pdo = new PDO(
            $dsn,
            $usuario,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );

        return $pdo;

    } catch (PDOException $e) {

        error_log('[database] ' . $e->getMessage());

        throw new ErrorApi(
            503,
            'database_unavailable',
            'No se pudo conectar con la base de datos'
        );
    }
}
