<?php
declare(strict_types=1);

/**
 * registrar_movimiento.php
 * Registra una entrada o salida de inventario de manera atómica mediante
 * transacción PDO (beginTransaction / commit / rollBack) y bloqueo FOR UPDATE.
 */

require_once 'verificar_sesion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

require_once 'conexion.php';

$idProducto = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT);
$tipo = isset($_POST['tipo']) && is_string($_POST['tipo']) ? trim($_POST['tipo']) : '';
$cantidad = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT);
$observacion = trim((string) ($_POST['observacion'] ?? ''));
$idUsuario = (int) $_SESSION['usuario_id'];

if ($idProducto === false || $idProducto === null || $idProducto < 1) {
    establecer_flash('danger', 'Debe seleccionar un producto válido.');
    header('Location: movimientos.php');
    exit;
}

if (!in_array($tipo, ['entrada', 'salida'], true)) {
    establecer_flash('danger', 'El tipo de movimiento debe ser entrada o salida.');
    header('Location: movimientos.php');
    exit;
}

if ($cantidad === false || $cantidad === null || $cantidad <= 0) {
    establecer_flash('danger', 'La cantidad del movimiento debe ser un entero mayor a 0.');
    header('Location: movimientos.php');
    exit;
}

if (mb_strlen($observacion) > 255) {
    establecer_flash('danger', 'La observación no puede superar los 255 caracteres.');
    header('Location: movimientos.php');
    exit;
}

try {
    $pdo->beginTransaction();

    // Bloquear fila del producto para evitar condiciones de carrera sobre el stock
    $stmtBloqueo = $pdo->prepare(
        'SELECT id_producto, codigo, nombre, stock_actual, stock_minimo, estado
         FROM productos
         WHERE id_producto = :id
         FOR UPDATE'
    );
    $stmtBloqueo->execute([':id' => $idProducto]);
    $producto = $stmtBloqueo->fetch();

    if (!$producto) {
        $pdo->rollBack();
        establecer_flash('danger', 'El producto seleccionado no existe.');
        header('Location: movimientos.php');
        exit;
    }

    if ((int) $producto['estado'] !== 1) {
        $pdo->rollBack();
        establecer_flash('warning', 'No se pueden registrar movimientos sobre un producto inactivo.');
        header('Location: movimientos.php');
        exit;
    }

    $stockActual = (int) $producto['stock_actual'];

    if ($tipo === 'salida' && $cantidad > $stockActual) {
        $pdo->rollBack();
        establecer_flash(
            'danger',
            "Operación rechazada: intenta retirar {$cantidad} unidades de «{$producto['nombre']}», pero solo hay {$stockActual} disponibles."
        );
        header("Location: movimientos.php?producto_id={$idProducto}");
        exit;
    }

    $nuevoStock = $tipo === 'entrada'
        ? $stockActual + $cantidad
        : $stockActual - $cantidad;

    // 1. Insertar movimiento auditable
    $stmtInsert = $pdo->prepare(
        'INSERT INTO movimientos (tipo, cantidad, observacion, id_producto, id_usuario)
         VALUES (:tipo, :cantidad, :observacion, :id_producto, :id_usuario)'
    );
    $stmtInsert->execute([
        ':tipo'        => $tipo,
        ':cantidad'    => $cantidad,
        ':observacion' => $observacion !== '' ? $observacion : null,
        ':id_producto' => $idProducto,
        ':id_usuario'  => $idUsuario,
    ]);

    // 2. Actualizar stock del producto automáticamente
    $stmtUpdate = $pdo->prepare(
        'UPDATE productos
         SET stock_actual = :nuevo_stock
         WHERE id_producto = :id_producto'
    );
    $stmtUpdate->execute([
        ':nuevo_stock' => $nuevoStock,
        ':id_producto' => $idProducto,
    ]);

    $pdo->commit();

    $etiquetaTipo = $tipo === 'entrada' ? 'Entrada' : 'Salida';
    $mensajeAlerta = $nuevoStock < (int) $producto['stock_minimo']
        ? " Atención: el stock quedó bajo el mínimo ({$nuevoStock} / {$producto['stock_minimo']})."
        : '';

    establecer_flash(
        'success',
        "{$etiquetaTipo} de {$cantidad} unid. registrada para «{$producto['nombre']}» ({$producto['codigo']}). Nuevo stock: {$nuevoStock}.{$mensajeAlerta}"
    );
    header('Location: movimientos.php');
    exit;
} catch (PDOException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error PDO en registrar_movimiento.php: ' . $error->getMessage());
    establecer_flash('danger', 'No fue posible registrar el movimiento por un error técnico.');
    header('Location: movimientos.php');
    exit;
}