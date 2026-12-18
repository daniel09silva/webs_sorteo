<?php
/**
 * El organizador es quien abre la página desde esta misma computadora
 * (http://localhost). Desde un celular o desde otra computadora, no.
 */
function esOrganizador(): bool
{
    // En Vercel (internet) nadie es organizador: el sorteo nuevo se hace desde localhost.
    if (getenv('VERCEL') !== false) {
        return false;
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    // Si hay un proxy de por medio, no confiamos en que sea local.
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return false;
    }
    return in_array($ip, ['127.0.0.1', '::1'], true);
}

/**
 * El botón "Hacer un sorteo nuevo" solo existe si está habilitado en
 * config.php ('boton_sorteo_nuevo' => true) y la página se abre desde esta computadora.
 */
function puedeHacerSorteoNuevo(array $config): bool
{
    return ($config['boton_sorteo_nuevo'] ?? false) === true && esOrganizador();
}
