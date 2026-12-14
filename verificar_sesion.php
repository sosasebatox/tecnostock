<?php
declare(strict_types=1);

/**
 * verificar_sesion.php
 * Inicia/valida la sesión nativa de PHP y protege las rutas privadas del sistema.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Almacena un mensaje flash en sesión para mostrarlo tras una redirección PRG.
 *
 * @param string $tipo    Clase semántica de Bootstrap: success, danger, warning, info.
 * @param string $mensaje Texto descriptivo para el usuario.
 */
function establecer_flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'] = [
        'tipo'    => $tipo,
        'mensaje' => $mensaje,
    ];
}

/**
 * Recupera y elimina el mensaje flash almacenado en sesión.
 *
 * @return array{tipo: string, mensaje: string}|null
 */
function obtener_flash(): ?array
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

// Verificación estricta de sesión autenticada
if (
    !isset($_SESSION['usuario_id']) ||
    !is_int($_SESSION['usuario_id']) ||
    $_SESSION['usuario_id'] <= 0
) {
    establecer_flash('warning', 'Debe iniciar sesión para acceder al panel de inventario.');
    header('Location: login.php');
    exit;
}