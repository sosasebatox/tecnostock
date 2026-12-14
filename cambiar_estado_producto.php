<?php
declare(strict_types=1);

/**
 * cambiar_estado_producto.php
 * Desactiva o reactiva lógicamente un producto mediante UPDATE vía POST.
 * Nunca utiliza DELETE físico para preservar la integridad del historial de movimientos.
 */

require_once 'verificar_sesion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

require_once 'conexion.php';

$idProducto = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT);
$nuevoEstado = filter_input(INPUT_POST, 'nuevo_estado', FILTER_VALIDATE_INT);

if (
    $idProducto === false ||
    $idProducto === null ||
    $idProducto < 1 ||
    !in_array($nuevoEstado, [0, 1], true)
) {
    establecer_flash('danger', 'Parámetros inválidos para cambiar el estado del producto.');
    header('Location: listar_productos.php');
    exit;
}

try {
    $stmtInfo = $pdo->prepare('SELECT codigo, nombre FROM productos WHERE id_producto = :id LIMIT 1');
    $stmtInfo->execute([':id' => $idProducto]);
    $producto = $stmtInfo->fetch();

    if (!$producto) {
        establecer_flash('warning', 'El producto seleccionado no existe.');
        header('Location: listar_productos.php');
        exit;
    }

    $stmtUpdate = $pdo->prepare('UPDATE productos SET estado = :estado WHERE id_producto = :id');
    $stmtUpdate->execute([
        ':estado' => $nuevoEstado,
        ':id'     => $idProducto,
    ]);

    $accionTexto = $nuevoEstado === 1 ? 'reactivado' : 'desactivado';
    establecer_flash(
        'success',
        "El producto «{$producto['nombre']}» ({$producto['codigo']}) ha sido {$accionTexto} correctamente."
    );
} catch (PDOException $error) {
    error_log('Error PDO en cambiar_estado_producto.php: ' . $error->getMessage());
    establecer_flash('danger', 'No fue posible cambiar el estado del producto.');
}

header('Location: listar_productos.php');
exit;