<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/organizador.php';
require_once __DIR__ . '/almacen.php';
$archivo = __DIR__ . '/data/sorteo.json';

function responder(int $codigo, array $datos): never
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Fisher–Yates con random_int (más seguro que shuffle). */
function barajar(array $lista): array
{
    for ($i = count($lista) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$lista[$i], $lista[$j]] = [$lista[$j], $lista[$i]];
    }
    return $lista;
}

/** ¿Estas asignaciones respetan las exclusiones y las reglas de config.php? */
function cumpleReglas(array $asignaciones, array $exclusiones, array $soloPuedeTocar): bool
{
    foreach ($exclusiones as [$a, $b]) {
        if (($asignaciones[$a] ?? null) === $b || ($asignaciones[$b] ?? null) === $a) {
            return false;
        }
    }
    foreach ($soloPuedeTocar as $persona => $opciones) {
        if (!in_array($asignaciones[$persona] ?? null, $opciones, true)) {
            return false;
        }
    }
    return true;
}

/**
 * Arma una sola cadena cerrada al azar: A -> B -> C -> ... -> A.
 * Así nadie se saca a sí mismo y no hay parejas que se regalen entre ellas.
 */
function generarSorteo(array $nombres, array $exclusiones, array $soloPuedeTocar): array
{
    $total = count($nombres);
    for ($intento = 0; $intento < 20000; $intento++) {
        $orden = barajar($nombres);
        $asignaciones = [];
        for ($i = 0; $i < $total; $i++) {
            $asignaciones[$orden[$i]] = $orden[($i + 1) % $total];
        }
        if (cumpleReglas($asignaciones, $exclusiones, $soloPuedeTocar)) {
            return $asignaciones;
        }
    }
    throw new RuntimeException('No se pudo armar un sorteo que respete las reglas de config.php. Revisa las exclusiones y "solo_puede_tocar".');
}

/* ---------- Configuración ---------- */

$nombres = array_values($config['participantes']);
$exclusiones = $config['exclusiones'] ?? [];
$soloPuedeTocar = $config['solo_puede_tocar'] ?? [];

$errorConfig = null;
if (count($nombres) < 3 || count(array_unique($nombres)) !== count($nombres)) {
    $errorConfig = 'Revisa config.php: hacen falta al menos 3 nombres y ninguno puede repetirse.';
}
foreach ($soloPuedeTocar as $persona => $opciones) {
    foreach (array_merge([$persona], $opciones) as $n) {
        if (!in_array($n, $nombres, true)) {
            $errorConfig = "Revisa \"solo_puede_tocar\" en config.php: \"$n\" no está en la lista de participantes.";
        }
    }
}
if ($errorConfig) {
    responder(500, ['error' => 'config', 'mensaje' => $errorConfig]);
}

$firma = hash('sha256', json_encode([$nombres, $exclusiones, $soloPuedeTocar], JSON_UNESCAPED_UNICODE));

$nuevoSorteo = function () use ($nombres, $exclusiones, $soloPuedeTocar, $firma): array {
    // Números de boleto al azar, distintos en cada sorteo.
    $numeros = [];
    $usados = [];
    foreach ($nombres as $nombre) {
        do {
            $numero = random_int(1, 9999);
        } while (isset($usados[$numero]));
        $usados[$numero] = true;
        $numeros[$nombre] = $numero;
    }

    return [
        'id' => bin2hex(random_bytes(6)),
        'firma' => $firma,
        'creado' => date(DATE_ATOM),
        'numeros' => $numeros,
        'asignaciones' => generarSorteo($nombres, $exclusiones, $soloPuedeTocar),
        'abiertos' => [],
    ];
};

/* ---------- Cargar el sorteo guardado ---------- */

try {
    $almacen = abrirAlmacen($config, $archivo);
} catch (Throwable $e) {
    error_log('Amigo secreto, base de datos: ' . $e->getMessage());
    responder(500, ['error' => 'base_de_datos', 'mensaje' => 'No se pudo conectar con la base de datos. Revisa DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME y DB_PASSWORD (en .env o en las variables de entorno de Vercel).']);
}

function terminar(Almacen $almacen, ?array $guardar, int $codigo, array $datos): never
{
    if ($guardar !== null) {
        $almacen->guardar($guardar);
    }
    $almacen->soltar();
    responder($codigo, $datos);
}

$estado = $almacen->leer();
$cambio = null;

try {
    if (!is_array($estado)) {
        $estado = $nuevoSorteo();
        $cambio = $estado;
    } elseif (($estado['firma'] ?? '') !== $firma) {
        // Cambió config.php. Si son las mismas personas y el sorteo actual ya
        // cumple las reglas nuevas, se conserva (nadie pierde su boleto).
        $mismasPersonas = array_keys($estado['asignaciones'] ?? []) == $nombres
            || (count($estado['asignaciones'] ?? []) === count($nombres)
                && !array_diff($nombres, array_keys($estado['asignaciones'])));
        if ($mismasPersonas && cumpleReglas($estado['asignaciones'], $exclusiones, $soloPuedeTocar)) {
            $estado['firma'] = $firma;
        } else {
            $estado = $nuevoSorteo();
        }
        $cambio = $estado;
    }
} catch (RuntimeException $e) {
    terminar($almacen, null, 500, ['error' => 'sorteo', 'mensaje' => $e->getMessage()]);
}

$numeroDe = fn(string $nombre): int => (int)($estado['numeros'][$nombre] ?? (array_search($nombre, $nombres, true) + 1));

/* ---------- Acciones ---------- */

$accion = $_GET['accion'] ?? $_POST['accion'] ?? 'estado';

if ($accion === 'estado') {
    $lista = [];
    foreach ($nombres as $nombre) {
        $lista[] = [
            'nombre' => $nombre,
            'numero' => $numeroDe($nombre),
            'abierto' => isset($estado['abiertos'][$nombre]),
        ];
    }
    // Los boletos salen ordenados por su número, que cambia en cada sorteo.
    usort($lista, fn($a, $b) => $a['numero'] <=> $b['numero']);
    terminar($almacen, $cambio, 200, ['id' => $estado['id'], 'participantes' => $lista]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    terminar($almacen, $cambio, 405, ['error' => 'metodo', 'mensaje' => 'Usa POST para esta acción.']);
}

if ($accion === 'abrir') {
    $nombre = (string)($_POST['nombre'] ?? '');

    if (!in_array($nombre, $nombres, true)) {
        terminar($almacen, $cambio, 404, ['error' => 'nombre', 'mensaje' => 'Ese nombre no está en el sorteo.']);
    }

    // Cada boleto se abre una sola vez. Después ya nadie lo puede volver a ver.
    if (isset($estado['abiertos'][$nombre])) {
        terminar($almacen, $cambio, 409, [
            'error' => 'ya_abierto',
            'mensaje' => 'Este boleto ya se abrió y no se puede volver a abrir.',
        ]);
    }

    $estado['abiertos'][$nombre] = ['fecha' => date(DATE_ATOM)];
    terminar($almacen, $estado, 200, [
        'para' => $estado['asignaciones'][$nombre],
        'numero' => $numeroDe($nombre),
    ]);
}

if ($accion === 'reiniciar') {
    if (!puedeHacerSorteoNuevo($config)) {
        terminar($almacen, $cambio, 403, [
            'error' => 'organizador',
            'mensaje' => 'El sorteo nuevo está deshabilitado en config.php o no se pidió desde la computadora del organizador.',
        ]);
    }
    try {
        terminar($almacen, $nuevoSorteo(), 200, ['ok' => true]);
    } catch (RuntimeException $e) {
        terminar($almacen, null, 500, ['error' => 'sorteo', 'mensaje' => $e->getMessage()]);
    }
}

terminar($almacen, $cambio, 400, ['error' => 'accion', 'mensaje' => 'Acción desconocida.']);
