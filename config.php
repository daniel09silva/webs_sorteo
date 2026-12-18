<?php
/*
 * Configuración del sorteo.
 *
 * - participantes: los nombres tal como se verán en los boletos (sin repetir).
 * - exclusiones: parejas que NO deben tocarse entre sí (por ejemplo, esposos).
 *   Ejemplo: [['José', 'Rosa']]. Déjalo vacío [] si no hace falta.
 * - solo_puede_tocar: a quién le puede tocar cada persona. Si alguien no
 *   aparece aquí, le puede tocar cualquiera.
 *
 * - boton_sorteo_nuevo: true para mostrar el botón "Hacer un sorteo nuevo".
 *   Aun activado, solo aparece y funciona al abrir http://localhost:8090 en
 *   esta computadora; nunca en los celulares. Déjalo en false para que nadie
 *   pueda rehacer el sorteo por accidente.
 *
 * - musica: ruta del archivo de música de fondo. Pon el archivo en
 *   assets/musica/ con el nombre fondo.mp3 (o cambia la ruta aquí).
 *
 * La conexión a Postgres se lee del archivo .env (DB_HOST, DB_PORT,
 * DB_DATABASE, DB_USERNAME, DB_PASSWORD). Si DB_HOST está vacío, el sorteo se
 * guarda en data/sorteo.json.
 *
 * Si cambias participantes, exclusiones o solo_puede_tocar y el sorteo actual
 * ya no cumple las reglas, se vuelve a hacer desde cero.
 */

$env = [];
if (is_file(__DIR__ . '/.env')) {
    foreach (file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
        if (str_starts_with(ltrim($linea), '#') || !str_contains($linea, '=')) {
            continue;
        }
        [$clave, $valor] = explode('=', $linea, 2);
        $env[trim($clave)] = trim(trim($valor), "\"'");
    }
}
// En Vercel no hay archivo .env: los datos vienen de las variables de entorno del proyecto.
foreach (['DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'] as $clave) {
    if (!isset($env[$clave]) && getenv($clave) !== false) {
        $env[$clave] = getenv($clave);
    }
}

return [
    'anio' => 2026,
    'fecha_intercambio' => '24 de diciembre',
    'presupuesto' => 'Hasta S/ 30',

    'participantes' => [
        'José',
        'Daniel',
        'Edwin',
        'Valentina',
        'Rosa',
        'María Rosa',
        'Dorita',
        'Herminia',
        'Gonzalo',
        'Fabrizio',
    ],

    'exclusiones' => [],

    // A Daniel solo le puede tocar Rosa o Valentina.
    'solo_puede_tocar' => [
        'Daniel' => ['Rosa', 'Valentina'],
    ],

    // Cambia a true para habilitar el botón "Hacer un sorteo nuevo" (solo en esta computadora).
    'boton_sorteo_nuevo' => true,

    'musica' => 'assets/musica/fondo.mp3',

    'postgres' => [
        'host' => $env['DB_HOST'] ?? '',
        'puerto' => (int)($env['DB_PORT'] ?? 5432),
        'base' => $env['DB_DATABASE'] ?? '',
        'usuario' => $env['DB_USERNAME'] ?? '',
        'clave' => $env['DB_PASSWORD'] ?? '',
    ],
];
