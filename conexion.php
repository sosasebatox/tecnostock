<?php
declare(strict_types=1);

/**
 * conexion.php
 * Establece la conexión centralizada con MySQL mediante PDO y consultas preparadas nativas.
 */

$host = 'localhost';
$baseDatos = 'tecnostock';
$usuario = 'root';
$clave = '';

$dsn = "mysql:host={$host};dbname={$baseDatos};charset=utf8mb4";

$opciones = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $usuario, $clave, $opciones);
} catch (PDOException $error) {
    error_log('Error de conexión PDO en TecnoStock: ' . $error->getMessage());
    http_response_code(500);
    exit('No fue posible conectar con el servicio de base de datos. Intente nuevamente más tarde.');
}