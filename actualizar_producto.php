<?php
declare(strict_types=1);

/**
 * actualizar_producto.php
 * Procesa la actualización de un producto existente mediante PDO preparado y PRG.
 */

require_once 'verificar_sesion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

require_once 'conexion.php';

$idProducto = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT);
if ($idProducto === false || $idProducto === null || $idProducto < 1) {
    establecer_flash('danger', 'Identificador de producto inválido.');
    header('Location: listar_productos.php');
    exit;
}

$codigo = strtoupper(trim((string) ($_POST['codigo'] ?? '')));
$nombre = trim((string) ($_POST['nombre'] ?? ''));
$descripcion = trim((string) ($_POST['descripcion'] ?? ''));
$categoriaId = filter_input(INPUT_POST, 'id_categoria', FILTER_VALIDATE_INT);
$precio = filter_input(INPUT_POST, 'precio', FILTER_VALIDATE_FLOAT);
$stockActual = filter_input(INPUT_POST, 'stock_actual', FILTER_VALIDATE_INT);
$stockMinimo = filter_input(INPUT_POST, 'stock_minimo', FILTER_VALIDATE_INT);

$errores = [];

if ($codigo === '' || mb_strlen($codigo) > 20 || !preg_match('/^[A-Z0-9-]+$/', $codigo)) {
    $errores[] = 'El código es obligatorio, máximo 20 caracteres y solo admite letras mayúsculas, números y guiones.';
}

if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 100) {
    $errores[] = 'El nombre debe tener entre 3 y 100 caracteres.';
}

if (mb_strlen($descripcion) > 255) {
    $errores[] = 'La descripción no puede superar los 255 caracteres.';
}

if ($categoriaId === false || $categoriaId === null || $categoriaId < 1) {
    $errores[] = 'Debe seleccionar una categoría válida.';
}

if ($precio === false || $precio === null || $precio < 0) {
    $errores[] = 'El precio debe ser un número válido mayor o igual a 0.';
}

if ($stockActual === false || $stockActual === null || $stockActual < 0) {
    $errores[] = 'El stock actual debe ser un número entero mayor o igual a 0.';
}

if ($stockMinimo === false || $stockMinimo === null || $stockMinimo < 0) {
    $errores[] = 'El stock mínimo debe ser un número entero mayor o igual a 0.';
}

if ($errores !== []) {
    establecer_flash('danger', implode(' ', $errores));
    header("Location: editar_producto.php?id={$idProducto}");
    exit;
}

try {
    // Validar que la categoría exista
    $stmtCat = $pdo->prepare('SELECT id_categoria FROM categorias WHERE id_categoria = :id LIMIT 1');
    $stmtCat->execute([':id' => $categoriaId]);
    if (!$stmtCat->fetch()) {
        establecer_flash('danger', 'La categoría seleccionada no es válida.');
        header("Location: editar_producto.php?id={$idProducto}");
        exit;
    }

    $sql = 'UPDATE productos
            SET codigo = :codigo,
                nombre = :nombre,
                descripcion = :descripcion,
                precio = :precio,
                stock_actual = :stock_actual,
                stock_minimo = :stock_minimo,
                id_categoria = :id_categoria
            WHERE id_producto = :id_producto';

    $sentencia = $pdo->prepare($sql);
    $sentencia->execute([
        ':codigo'       => $codigo,
        ':nombre'       => $nombre,
        ':descripcion'  => $descripcion !== '' ? $descripcion : null,
        ':precio'       => round((float) $precio, 2),
        ':stock_actual' => $stockActual,
        ':stock_minimo' => $stockMinimo,
        ':id_categoria' => $categoriaId,
        ':id_producto'  => $idProducto,
    ]);

    establecer_flash('success', "Producto «{$nombre}» ({$codigo}) actualizado correctamente.");
    header('Location: listar_productos.php');
    exit;
} catch (PDOException $error) {
    error_log('Error PDO en actualizar_producto.php: ' . $error->getMessage());

    if ((string) $error->getCode() === '23000') {
        establecer_flash('danger', "El código «{$codigo}» ya pertenece a otro producto.");
    } else {
        establecer_flash('danger', 'No fue posible actualizar el producto. Intente nuevamente.');
    }

    header("Location: editar_producto.php?id={$idProducto}");
    exit;
}