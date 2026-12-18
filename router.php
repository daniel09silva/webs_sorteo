<?php
/*
 * Router para el servidor de PHP (php -S 0.0.0.0:8090 router.php).
 * Bloquea los archivos privados: .env (claves de la base de datos),
 * data/ (el sorteo con las parejas) y los archivos internos de PHP.
 */
$ruta = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$ruta = '/' . ltrim(str_replace('\\', '/', $ruta), '/');

$bloqueado = preg_match('#/\.#', $ruta)                       // .env, .htaccess, etc.
    || preg_match('#^/data(/|$)#i', $ruta)                     // sorteo.json
    || preg_match('#^/(config|almacen|organizador|router)\.php$#i', $ruta);

if ($bloqueado) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'No encontrado';
    return true;
}

return false; // el servidor sirve el archivo normalmente
