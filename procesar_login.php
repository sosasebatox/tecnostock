<?php
declare(strict_types=1);

/**
 * procesar_login.php
 * Valida credenciales mediante PDO + password_verify() e inicia sesión segura.
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once 'conexion.php';

$correoRaw = $_POST['correo'] ?? '';
$clave = $_POST['clave'] ?? '';

$correo = is_string($correoRaw) ? mb_strtolower(trim($correoRaw)) : '';

// Guardar correo para repoblar el formulario en caso de error
$_SESSION['login_correo_previo'] = $correo;

// Validación en el servidor
if (
    $correo === '' ||
    mb_strlen($correo) > 120 ||
    filter_var($correo, FILTER_VALIDATE_EMAIL) === false ||
    !is_string($clave) ||
    $clave === '' ||
    mb_strlen($clave) < 6
) {
    $_SESSION['flash'] = [
        'tipo'    => 'danger',
        'mensaje' => 'Ingrese un correo electrónico válido y una contraseña de al menos 6 caracteres.',
    ];
    header('Location: login.php');
    exit;
}

try {
    $sql = 'SELECT id_usuario, nombre, correo, clave, estado
            FROM usuarios
            WHERE correo = :correo
            LIMIT 1';

    $sentencia = $pdo->prepare($sql);
    $sentencia->execute([':correo' => $correo]);
    $usuario = $sentencia->fetch();

    if (!$usuario || !password_verify($clave, $usuario['clave'])) {
        $_SESSION['flash'] = [
            'tipo'    => 'danger',
            'mensaje' => 'Correo electrónico o contraseña incorrectos.',
        ];
        header('Location: login.php');
        exit;
    }

    if ((int) $usuario['estado'] !== 1) {
        $_SESSION['flash'] = [
            'tipo'    => 'warning',
            'mensaje' => 'Su cuenta de usuario está desactivada. Contacte al administrador.',
        ];
        header('Location: login.php');
        exit;
    }

    // Regenerar identificador de sesión para prevenir fijación de sesión
    session_regenerate_id(true);
    unset($_SESSION['login_correo_previo']);

    $_SESSION['usuario_id']     = (int) $usuario['id_usuario'];
    $_SESSION['usuario_nombre'] = (string) $usuario['nombre'];
    $_SESSION['usuario_correo'] = (string) $usuario['correo'];

    $_SESSION['flash'] = [
        'tipo'    => 'success',
        'mensaje' => 'Bienvenido/a al sistema, ' . (string) $usuario['nombre'] . '.',
    ];

    header('Location: index.php');
    exit;
} catch (PDOException $error) {
    error_log('Error PDO en procesar_login.php: ' . $error->getMessage());
    $_SESSION['flash'] = [
        'tipo'    => 'danger',
        'mensaje' => 'Ocurrió un problema técnico al validar sus credenciales. Intente nuevamente.',
    ];
    header('Location: login.php');
    exit;
}