<?php
declare(strict_types=1);

function iniciar_sesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $esHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_name('BINGO_SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $esHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function obtener_csrf_token(): string
{
    iniciar_sesion();

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function exigir_csrf(?string $tokenExplicito = null): void
{
    iniciar_sesion();

    $esperado = $_SESSION['csrf_token'] ?? '';
    $recibido = $tokenExplicito ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    if (
        !is_string($esperado) ||
        $esperado === '' ||
        !is_string($recibido) ||
        $recibido === '' ||
        !hash_equals($esperado, $recibido)
    ) {
        throw new ErrorApi(
            403,
            'invalid_csrf',
            'Token CSRF ausente o no válido'
        );
    }
}

/**
 * Registra una nueva cuenta en MariaDB y devuelve sus datos públicos.
 *
 * @return array{id: int, email: string, alias: string}
 */
function registrar_usuario(mixed $emailRaw, mixed $aliasRaw, mixed $passwordRaw): array
{
    if (!is_string($emailRaw) || !is_string($aliasRaw) || !is_string($passwordRaw)) {
        throw new ErrorApi(
            422,
            'invalid_input',
            'Email, alias y contraseña deben ser cadenas de texto'
        );
    }

    $email = mb_strtolower(trim($emailRaw));
    $alias = trim($aliasRaw);
    $password = $passwordRaw;

    if ($email === '' || mb_strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        throw new ErrorApi(
            422,
            'invalid_email',
            'Introduce un correo electrónico válido'
        );
    }

    if (mb_strlen($alias) < 2 || mb_strlen($alias) > 30) {
        throw new ErrorApi(
            422,
            'invalid_alias',
            'El alias debe tener entre 2 y 30 caracteres'
        );
    }

    if (strlen($password) < 8 || strlen($password) > 72) {
        throw new ErrorApi(
            422,
            'invalid_password',
            'La contraseña debe tener entre 8 y 72 caracteres'
        );
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $pdo = conexion_db();

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO usuarios (email, alias, password_hash) VALUES (:email, :alias, :password_hash)'
        );
        $stmt->execute([
            ':email' => $email,
            ':alias' => $alias,
            ':password_hash' => $hash,
        ]);

        return [
            'id' => (int) $pdo->lastInsertId(),
            'email' => $email,
            'alias' => $alias,
        ];
    } catch (PDOException $e) {
        $codigoSql = (int) ($e->errorInfo[1] ?? 0);
        if ($e->getCode() === '23000' || $codigoSql === 1062) {
            throw new ErrorApi(
                422,
                'email_taken',
                'Ya existe una cuenta registrada con ese correo electrónico'
            );
        }

        error_log('[auth:register] ' . $e->getMessage());
        throw new ErrorApi(
            500,
            'database_error',
            'No se pudo completar el registro'
        );
    }
}

/**
 * Autentica credenciales y abre sesión regenerando ID y token CSRF.
 *
 * @return array{usuario: array{id: int, email: string, alias: string}, csrf_token: string}
 */
function iniciar_sesion_usuario(mixed $emailRaw, mixed $passwordRaw): array
{
    if (!is_string($emailRaw) || !is_string($passwordRaw)) {
        throw new ErrorApi(
            401,
            'invalid_credentials',
            'Correo o contraseña incorrectos'
        );
    }

    $email = mb_strtolower(trim($emailRaw));
    if ($email === '' || $passwordRaw === '') {
        throw new ErrorApi(
            401,
            'invalid_credentials',
            'Correo o contraseña incorrectos'
        );
    }

    $pdo = conexion_db();
    $stmt = $pdo->prepare(
        'SELECT id, email, alias, password_hash FROM usuarios WHERE email = :email LIMIT 1'
    );
    $stmt->execute([':email' => $email]);
    $fila = $stmt->fetch();

    if (!$fila || !password_verify($passwordRaw, (string) $fila['password_hash'])) {
        throw new ErrorApi(
            401,
            'invalid_credentials',
            'Correo o contraseña incorrectos'
        );
    }

    iniciar_sesion();
    session_regenerate_id(true);

    $_SESSION['usuario_id'] = (int) $fila['id'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    return [
        'usuario' => [
            'id' => (int) $fila['id'],
            'email' => (string) $fila['email'],
            'alias' => (string) $fila['alias'],
        ],
        'csrf_token' => $_SESSION['csrf_token'],
    ];
}

/**
 * Devuelve la cuenta pública de la sesión activa o null si no hay sesión.
 *
 * @return ?array{id: int, email: string, alias: string}
 */
function obtener_usuario_sesion(): ?array
{
    iniciar_sesion();

    $usuarioId = $_SESSION['usuario_id'] ?? null;
    if (!is_int($usuarioId) || $usuarioId <= 0) {
        return null;
    }

    $pdo = conexion_db();
    $stmt = $pdo->prepare(
        'SELECT id, email, alias FROM usuarios WHERE id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $usuarioId]);
    $fila = $stmt->fetch();

    if (!$fila) {
        cerrar_sesion_usuario();
        return null;
    }

    return [
        'id' => (int) $fila['id'],
        'email' => (string) $fila['email'],
        'alias' => (string) $fila['alias'],
    ];
}

/**
 * Exige una sesión activa; si no existe, responde 401.
 *
 * @return array{id: int, email: string, alias: string}
 */
function exigir_sesion(): array
{
    $usuario = obtener_usuario_sesion();

    if ($usuario === null) {
        throw new ErrorApi(
            401,
            'unauthorized',
            'Debes iniciar sesión para realizar esta acción'
        );
    }

    return $usuario;
}

/**
 * Cierra la sesión activa y elimina explícitamente la cookie de sesión.
 */
function cerrar_sesion_usuario(): void
{
    iniciar_sesion();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'] ?: '',
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]
        );
    }

    session_destroy();
}
