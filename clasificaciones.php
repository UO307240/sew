<?php
declare(strict_types=1);
require_once 'php/controladorClasificaciones.php';

$controlador = new ControladorClasificaciones();
$contenidoMain = $controlador->obtenerContenidoMain();
?>

<!DOCTYPE HTML>

<html lang="es">
<head>

    <meta charset="UTF-8" />
    <title>LaVuelta2026</title>

    <meta name="author" content="Darío González Martínez" />
    <meta name="description" content="Documento clasificaciones.php del proyecto LaVuelta2026" />
    
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <link rel="icon" href="multimedia/favicon.ico">
    <link rel="stylesheet" type="text/css" href="estilo/estilo.css" />
    <link rel="stylesheet" type="text/css" href="estilo/layout.css" />
    <script src="js/menu.js" defer></script>
    <script src="js/buscador.js" defer></script>
</head>

<body>

    <header>
        <h1><a href="index.html" title="Página principal de La Vuelta 2026">LaVuelta2026</a></h1>
        <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false">☰</button>
        <nav>
            <a href="index.html" title="Página principal de La Vuelta 2026">Inicio</a>
            <a href="ciclista.html" title="Información sobre el ciclista">Ciclista</a>
            <a href="equipo.html" title="Información sobre el equipo del ciclista">Equipo</a>
            <a href="etapa.html" title="Detalles del recorrido de la etapa">Etapa</a>
            <a href="meteorologia.html" title="Información meteorológica de la etapa">Meteorología</a>
            <a href="clasificaciones.php" title="Clasificaciones generales y de etapa">Clasificaciones</a>
            <a href="juegos.html" title="Juegos y cuestionario interactivo sobre la etapa">Juegos</a>
            <a href="ayuda.html" title="Ayuda y guía de uso del sitio web">Ayuda</a>
        </nav>
    </header>

     <!-- Herramientas -->
    <div>
        <search aria-label="Buscador">
            <label for="busqueda"><img src="multimedia/buscador.png" alt="icono lupa" width="16" height="16" /></label>
            <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar..." />
        </search>
        <a href="php/admin.php" title="Admin">
            <img src="multimedia/admin.png" alt="icono admin" width="16" height="16" />
            Admin
        </a>
    </div>

    <nav aria-label="migas">
        <ol>
            <li><a href="index.html" title="Página principal de La Vuelta 2026">Inicio</a></li>
            <li>>></li>
            <li>Clasificaciones</li>
        </ol>
    </nav>

    <main>
        <?= $contenidoMain ?>
    </main>
    
    <footer>
        <p>Darío González Martínez</p>
        <address>
            <a href="mailto:uo307240@uniovi.es">UO307240@uniovi.es</a>
        </address>
    </footer>
</body>
</html>