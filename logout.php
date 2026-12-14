<?php
declare(strict_types=1);

/**
 * logout.php
 * Cierra de forma segura la sesión del usuario autenticado y redirige al login.
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vaciar arreglo de sesión
$_SESSION = [];

// Eliminar cookie de sesión en el cliente si está activa
if (ini_get('session.use_cookies')) {
    $parametrosCookie = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $parametrosCookie['path'],
        $parametrosCookie['domain'],
        (bool) $parametrosCookie['secure'],
        (bool) $parametrosCookie['httponly']
    );
}

// Destruir la sesión actual en el servidor
session_destroy();

// Iniciar sesión limpia para mensaje flash PRG
session_start();
session_regenerate_id(true);
$_SESSION['flash'] = [
    'tipo'    => 'info',
    'mensaje' => 'Ha cerrado sesión correctamente.',
];

header('Location: login.php');
exit;