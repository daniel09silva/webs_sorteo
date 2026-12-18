<?php
declare(strict_types=1);

/**
 * Dónde se guarda el sorteo.
 *
 * - Si config.php tiene datos en 'postgres', se usa esa base de datos.
 * - Si no, se usa el archivo data/sorteo.json.
 *
 * En los dos casos el sorteo queda guardado: recargar la página o reiniciar
 * el servidor no borra nada.
 */
interface Almacen
{
    /** Bloquea el sorteo (para que dos personas no escriban a la vez) y lo devuelve. */
    public function leer(): ?array;

    public function guardar(array $estado): void;

    /** Libera el bloqueo. */
    public function soltar(): void;
}

final class AlmacenArchivo implements Almacen
{
    /** @var resource */
    private $fp;

    public function __construct(string $archivo)
    {
        if (!is_dir(dirname($archivo))) {
            @mkdir(dirname($archivo), 0775, true);
        }
        $fp = @fopen($archivo, 'c+');
        if ($fp === false) {
            // Pasa en Vercel si no se configuraron las variables DB_* de Postgres.
            throw new RuntimeException('No se puede guardar el sorteo en archivo y no hay base de datos configurada.');
        }
        $this->fp = $fp;
        flock($this->fp, LOCK_EX);
    }

    public function leer(): ?array
    {
        rewind($this->fp);
        $contenido = stream_get_contents($this->fp);
        $estado = $contenido ? json_decode($contenido, true) : null;
        return is_array($estado) ? $estado : null;
    }

    public function guardar(array $estado): void
    {
        ftruncate($this->fp, 0);
        rewind($this->fp);
        fwrite($this->fp, json_encode($estado, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        fflush($this->fp);
    }

    public function soltar(): void
    {
        flock($this->fp, LOCK_UN);
        fclose($this->fp);
    }
}

final class AlmacenPostgres implements Almacen
{
    private PDO $db;

    /**
     * @param string $archivoAnterior Si la base está vacía y existe este archivo,
     *                                se copia el sorteo que ya estaba en marcha.
     */
    public function __construct(array $cfg, private string $archivoAnterior)
    {
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
            $cfg['host'],
            (int)($cfg['puerto'] ?? 5432),
            $cfg['base'],
            $cfg['ssl'] ?? 'prefer'
        );
        $this->db = new PDO($dsn, $cfg['usuario'], $cfg['clave'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);

        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS amigo_secreto_sorteo (
                id          integer PRIMARY KEY,
                datos       jsonb,
                actualizado timestamptz NOT NULL DEFAULT now()
            )'
        );
        $this->db->exec('INSERT INTO amigo_secreto_sorteo (id, datos) VALUES (1, NULL) ON CONFLICT (id) DO NOTHING');
        $this->db->beginTransaction();
    }

    public function leer(): ?array
    {
        $fila = $this->db->query('SELECT datos FROM amigo_secreto_sorteo WHERE id = 1 FOR UPDATE')->fetch(PDO::FETCH_ASSOC);
        $estado = ($fila && $fila['datos'] !== null) ? json_decode($fila['datos'], true) : null;

        // Primera vez con Postgres: traer el sorteo que ya estaba en el archivo.
        if (!is_array($estado) && is_file($this->archivoAnterior)) {
            $anterior = json_decode((string)file_get_contents($this->archivoAnterior), true);
            if (is_array($anterior)) {
                $this->guardar($anterior);
                return $anterior;
            }
        }
        return is_array($estado) ? $estado : null;
    }

    public function guardar(array $estado): void
    {
        $consulta = $this->db->prepare('UPDATE amigo_secreto_sorteo SET datos = CAST(:datos AS jsonb), actualizado = now() WHERE id = 1');
        $consulta->execute(['datos' => json_encode($estado, JSON_UNESCAPED_UNICODE)]);
    }

    public function soltar(): void
    {
        if ($this->db->inTransaction()) {
            $this->db->commit();
        }
    }
}

function abrirAlmacen(array $config, string $archivo): Almacen
{
    $pg = $config['postgres'] ?? null;
    if (is_array($pg) && !empty($pg['host'])) {
        return new AlmacenPostgres($pg, $archivo);
    }
    return new AlmacenArchivo($archivo);
}
