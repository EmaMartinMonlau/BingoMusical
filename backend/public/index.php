<?php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bingo musical · Servidor PHP</title>
    <style>
        body {
            font-family: system-ui, -apple-system, sans-serif;
            background: #f4f6fa;
            color: #1d2b3a;
            margin: 0;
            padding: 40px 20px;
            text-align: center;
        }
        main {
            max-width: 640px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #d5dce5;
            border-radius: 14px;
            padding: 32px;
        }
        .acciones {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
            margin-top: 24px;
        }
        a.boton {
            display: inline-block;
            padding: 10px 18px;
            border-radius: 8px;
            background: #24476b;
            color: #fff;
            text-decoration: none;
            font-weight: 600;
        }
        a.boton.secundario {
            background: #e9eef5;
            color: #24476b;
        }
    </style>
</head>
<body>
    <main>
        <h1>Bingo musical por temas y emociones</h1>
        <p>Servidor PHP funcionando correctamente.</p>
        <div class="acciones">
            <a class="boton" href="/php/carton.php">Abrir vista PHP/HTML</a>
            <a class="boton secundario" href="/api/catalogo.php">Ver API de catálogo (JSON)</a>
        </div>
    </main>
</body>
</html>
