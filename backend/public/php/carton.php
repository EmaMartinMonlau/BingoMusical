
<?php

require_once __DIR__ . '/../../lib/canciones_prueba.php';

$canciones = obtenerCancionesPrueba();

function escapar(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bingo musical</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f4f8;
            padding: 30px;
            text-align: center;
        }

        .carton {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            max-width: 700px;
            margin: 30px auto;
        }

        .casilla {
            background: white;
            border: 2px solid #d5dce5;
            border-radius: 12px;
            padding: 25px 10px;
            min-height: 90px;
        }

        .casilla h3 {
            margin-top: 0;
            color: #24476b;
        }

        .casilla p {
            color: #666;
        }
    </style>
</head>

<body>

    <h1>🎵 Bingo musical</h1>
    <p>Tu primer cartón de canciones</p>

    <div class="carton">

        <?php foreach ($canciones as $cancion): ?>

            <div class="casilla">

                <h3>
                    <?= escapar($cancion['title']) ?>
                </h3>

                <p>
                    <?= escapar($cancion['artist']) ?>
                </p>

                <small>
                    <?= escapar($cancion['theme']) ?>
                </small>

            </div>

        <?php endforeach; ?>

    </div>

</body>
</html>
