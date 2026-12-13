-- ==========================================
-- TABLA 1: USUARIOS
-- ==========================================

CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) NOT NULL,
    alias VARCHAR(30) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_usuarios_email UNIQUE (email)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- TABLA 2: PARTIDAS
-- ==========================================

CREATE TABLE IF NOT EXISTS partidas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,

    modo ENUM('simple', 'mix') NOT NULL,
    filtros JSON NOT NULL,

    estado ENUM('active', 'finished') NOT NULL DEFAULT 'active',
    ronda TINYINT UNSIGNED NOT NULL DEFAULT 0,
    total_sorteo TINYINT UNSIGNED NOT NULL DEFAULT 0,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    linea BOOLEAN NOT NULL DEFAULT FALSE,

    request_id CHAR(36) NOT NULL,

    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT uq_partidas_request
        UNIQUE (usuario_id, request_id),

    CONSTRAINT fk_partidas_usuario
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ==========================================
-- TABLA 3: PARTIDA_CANCIONES
-- ==========================================

CREATE TABLE IF NOT EXISTS partida_canciones (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    partida_id INT UNSIGNED NOT NULL,

    origen_id INT UNSIGNED NOT NULL,

    title VARCHAR(255) NOT NULL,
    artist VARCHAR(255) NOT NULL,
    audio_path VARCHAR(500) NOT NULL,

    theme_slug VARCHAR(30) NOT NULL,
    emotion_slug VARCHAR(30) NOT NULL,

    posicion_sorteo TINYINT UNSIGNED NOT NULL,
    posicion_carton TINYINT UNSIGNED DEFAULT NULL,

    marcada BOOLEAN NOT NULL DEFAULT FALSE,

    CONSTRAINT uq_cancion_sorteo
        UNIQUE (partida_id, posicion_sorteo),

    CONSTRAINT uq_cancion_carton
        UNIQUE (partida_id, posicion_carton),

    CONSTRAINT uq_cancion_origen
        UNIQUE (partida_id, origen_id),

    CONSTRAINT chk_posicion_sorteo
        CHECK (posicion_sorteo BETWEEN 1 AND 15),

    CONSTRAINT chk_posicion_carton
        CHECK (
            posicion_carton IS NULL
            OR posicion_carton BETWEEN 0 AND 8
        ),

    CONSTRAINT fk_canciones_partida
        FOREIGN KEY (partida_id)
        REFERENCES partidas(id)
        ON DELETE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
