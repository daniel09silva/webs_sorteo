<?php
$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/organizador.php';
$organizador = puedeHacerSorteoNuevo($config);
$e =fn($texto) => str_replace('S/ ', "S/\u{00A0}", htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8'));
$total = count($config['participantes']);
$rutaMusica = $config['musica'] ?? '';
$musica = ($rutaMusica !== '' && is_file(__DIR__ . '/' . $rutaMusica))
    ? $rutaMusica . '?v=' . filemtime(__DIR__ . '/' . $rutaMusica)
    : null;
$colores = ['var(--luz-roja)', 'var(--luz-oro)', 'var(--luz-verde)', 'var(--luz-azul)', 'var(--luz-blanca)'];
$acebo = '<svg class="acebo" viewBox="0 0 48 30" aria-hidden="true">'
    . '<path d="M24 16C19 5 10 4 3 7c4 2 4 5 7 6-3 1-5 4-7 7 6 3 14 1 21-4z" fill="#1F6B4A"/>'
    . '<path d="M24 16c5-11 14-12 21-9-4 2-4 5-7 6 3 1 5 4 7 7-6 3-14 1-21-4z" fill="#2C8A5E"/>'
    . '<circle cx="20" cy="17" r="4" fill="#D7263D"/><circle cx="28" cy="17" r="4" fill="#E8414A"/><circle cx="24" cy="11" r="4" fill="#C21E33"/>'
    . '</svg>';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0E3B2C">
    <title>Amigo secreto, Navidad <?= $e($config['anio']) ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🎄</text></svg>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@600;800;900&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/estilos.css">
</head>
<body>
<canvas class="nieve" id="nieve" aria-hidden="true"></canvas>

<div class="guirnalda" aria-hidden="true">
    <?php for ($i = 0; $i < 18; $i++): ?>
        <span class="foco" style="--c: <?= $colores[$i % count($colores)] ?>; --i: <?= $i ?>; --r: <?= $i % 2 ? '9deg' : '-9deg' ?>"><i></i></span>
    <?php endfor; ?>
</div>

<main class="pagina">
    <header class="cabecera">
        <p class="saludo">Amigo secreto de la familia, Navidad <?= $e($config['anio']) ?></p>

        <svg class="arbol" viewBox="0 0 240 300" role="img" aria-label="Árbol de Navidad con regalos">
            <path class="arbol-luz" d="M120 0l9 18 20 3-14.5 14 3.4 20L120 45.6 102.1 55l3.4-20L91 21l20-3z" fill="#F2C94C"/>
            <path d="M120 120 216 242H24Z" fill="#1A5E41" stroke="#1A5E41" stroke-width="10" stroke-linejoin="round"/>
            <path d="M120 74 192 172H48Z" fill="#217350" stroke="#217350" stroke-width="10" stroke-linejoin="round"/>
            <path d="M120 40 166 110H74Z" fill="#2A8A60" stroke="#2A8A60" stroke-width="10" stroke-linejoin="round"/>
            <path d="M84 100q38 22 76-6M62 160q60 30 118-14M44 228q76 34 154-18" fill="none" stroke="#F2C94C" stroke-width="3" stroke-linecap="round" stroke-dasharray="1 7"/>
            <circle cx="104" cy="92" r="6" fill="#E8414A"/>
            <circle cx="142" cy="100" r="5.5" fill="#F6F4EF"/>
            <circle cx="88" cy="150" r="7" fill="#F2C94C"/>
            <circle cx="128" cy="164" r="6.5" fill="#E8414A"/>
            <circle cx="164" cy="150" r="6" fill="#7CC4FF"/>
            <circle cx="66" cy="214" r="7" fill="#F6F4EF"/>
            <circle cx="108" cy="230" r="7.5" fill="#7CC4FF"/>
            <circle cx="150" cy="222" r="7" fill="#F2C94C"/>
            <circle cx="184" cy="214" r="6.5" fill="#E8414A"/>
            <rect x="108" y="244" width="24" height="22" fill="#6B3E26"/>
            <rect x="34" y="246" width="58" height="46" rx="3" fill="#D7263D"/>
            <rect x="58" y="246" width="10" height="46" fill="#F2C94C"/>
            <path d="M63 246c-10-14-24-8-16 0zM63 246c10-14 24-8 16 0z" fill="#F2C94C"/>
            <rect x="150" y="256" width="56" height="36" rx="3" fill="#F6F4EF"/>
            <rect x="173" y="256" width="10" height="36" fill="#D7263D"/>
            <path d="M178 256c-9-12-22-7-15 0zM178 256c9-12 22-7 15 0z" fill="#D7263D"/>
            <rect x="96" y="268" width="48" height="24" rx="3" fill="#F2C94C"/>
            <rect x="116" y="268" width="8" height="24" fill="#1A5E41"/>
        </svg>

        <h1>¿A quién le regalas esta Navidad?</h1>
        <p class="intro">Busca el boleto con tu nombre y ábrelo. Raspa la parte dorada para descubrir quién es tu amigo secreto. Solo tú lo vas a ver.</p>
        <dl class="datos">
            <div><dt>Intercambio</dt><dd><?= $e($config['fecha_intercambio']) ?></dd></div>
            <div><dt>Presupuesto</dt><dd><?= $e($config['presupuesto']) ?></dd></div>
            <div><dt>Boletos abiertos</dt><dd id="contador">0 de <?= $total ?></dd></div>
        </dl>
    </header>

    <section class="seccion-rollo" aria-labelledby="titulo-rollo">
        <h2 id="titulo-rollo"><?= $acebo ?>Elige tu boleto</h2>
        <ul class="rollo" id="rollo" aria-live="polite">
            <li class="aviso">Cargando boletos…</li>
        </ul>
    </section>

    <footer class="pie">
        <p>Cada boleto se abre una sola vez. Desde esta página nadie puede ver las parejas del sorteo.</p>
        <p class="pie-feliz">Feliz Navidad <?= $e($config['anio']) ?></p>
        <?php if ($organizador): ?>
        <form class="organizador" id="organizador">
            <p class="organizador-titulo">Solo para el organizador</p>
            <p>Esto solo aparece en tu computadora. Un sorteo nuevo cierra todos los boletos y vuelve a repartir las parejas al azar.</p>
            <button class="btn btn-secundario" type="submit">Hacer un sorteo nuevo</button>
            <p class="organizador-msj" id="organizador-msj" role="status"></p>
        </form>
        <?php endif; ?>
    </footer>
</main>

<dialog class="ventana" id="ventana" aria-labelledby="ventana-titulo">
    <div class="ventana-caja">
        <section class="paso" data-paso="confirmar">
            <h2 id="ventana-titulo" class="paso-titulo">¿Eres <span data-nombre></span>?</h2>
            <p>Tu boleto se abre una sola vez. Después nadie lo podrá volver a ver, ni siquiera tú, así que recuerda bien el nombre.</p>
            <div class="acciones">
                <button class="btn btn-primario" type="button" data-accion="abrir">Sí, abrir mi boleto</button>
                <button class="btn btn-secundario" type="button" data-accion="cerrar">No soy yo</button>
            </div>
        </section>

        <section class="paso" data-paso="raspar" hidden>
            <article class="premio" id="premio">
                <header class="premio-cabeza">
                    <span class="premio-num" id="premio-num">Nº 0001</span>
                    <?= $acebo ?>
                </header>
                <p class="premio-de"><span data-nombre></span>, tu amigo secreto es</p>
                <div class="raspadito">
                    <p class="premio-nombre" id="premio-nombre" aria-hidden="true"></p>
                    <canvas id="lienzo" aria-hidden="true"></canvas>
                </div>
                <p class="premio-pie">Intercambio el <?= $e($config['fecha_intercambio']) ?>. <?= $e($config['presupuesto']) ?>.</p>
            </article>
            <p class="ayuda" id="ayuda">Raspa la parte dorada con el dedo.</p>
            <div class="acciones">
                <button class="btn btn-enlace" type="button" data-accion="revelar">Mostrar sin raspar</button>
                <button class="btn btn-primario" type="button" data-accion="cerrar" id="listo" hidden>Listo, lo guardo en secreto</button>
            </div>
        </section>

        <section class="paso" data-paso="error" hidden>
            <h2 class="paso-titulo" id="error-titulo">Este boleto ya está abierto</h2>
            <p id="error-texto"></p>
            <div class="acciones">
                <button class="btn btn-primario" type="button" data-accion="cerrar">Volver a los boletos</button>
            </div>
        </section>
    </div>
</dialog>

<?php if ($musica): ?>
<audio id="musica" src="<?= $e($musica) ?>" loop preload="auto"></audio>
<button class="musica" id="boton-musica" type="button" aria-pressed="false" aria-label="Música de fondo">
    <svg class="musica-nota" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18.5a3 3 0 1 1-2-2.83V5.5l12-2.5v12.5a3 3 0 1 1-2-2.83V7.4L9 9.07z"/></svg>
    <svg class="musica-off" viewBox="0 0 24 24" aria-hidden="true"><path d="M3.3 2.3 21.7 20.7l-1.4 1.4-4.6-4.6a3 3 0 1 1-1.7-2.9l-5-5v9a3 3 0 1 1-2-2.83V7.6L1.9 3.7zM19 3v10.9l-2-2V7.4l-5.4 1.1L9.9 6.8z"/></svg>
    <span class="musica-texto">Música</span>
</button>
<?php endif; ?>

<script src="assets/app.js"></script>
</body>
</html>
