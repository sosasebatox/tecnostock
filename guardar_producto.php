<?php
declare(strict_types=1);

/**
 * guardar_producto.php
 * Procesa el registro de un nuevo producto con validación estricta en servidor,
 * control de código único (SQLSTATE 23000) y patrón PRG.
 */

require_once 'verificar_sesion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

require_once 'conexion.php';

$codigo = strtoupper(trim((string) ($_POST['codigo'] ?? '')));
$nombre = trim((string) ($_POST['nombre'] ?? ''));
$descripcion = trim((string) ($_POST['descripcion'] ?? ''));
$categoriaId = filter_input(INPUT_POST, 'id_categoria', FILTER_VALIDATE_INT);
$precio = filter_input(INPUT_POST, 'precio', FILTER_VALIDATE_FLOAT);
$stockActual = filter_input(INPUT_POST, 'stock_actual', FILTER_VALIDATE_INT);
$stockMinimo = filter_input(INPUT_POST, 'stock_minimo', FILTER_VALIDATE_INT);

// Preservar valores ingresados en caso de error
$_SESSION['form_data'] = [
    'codigo'       => $codigo,
    'nombre'       => $nombre,
    'descripcion'  => $descripcion,
    'id_categoria' => $_POST['id_categoria'] ?? '',
    'precio'       => $_POST['precio'] ?? '',
    'stock_actual' => $_POST['stock_actual'] ?? '0',
    'stock_minimo' => $_POST['stock_minimo'] ?? '0',
];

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
    header('Location: crear_producto.php');
    exit;
}

try {
    // Verificar que la categoría exista y esté activa
    $stmtCat = $pdo->prepare('SELECT id_categoria FROM categorias WHERE id_categoria = :id AND estado = 1 LIMIT 1');
    $stmtCat->execute([':id' => $categoriaId]);
    if (!$stmtCat->fetch()) {
        establecer_flash('danger', 'La categoría seleccionada no existe o se encuentra inactiva.');
        header('Location: crear_producto.php');
        exit;
    }

    $sql = 'INSERT INTO productos (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, id_categoria)
            VALUES (:codigo, :nombre, :descripcion, :precio, :stock_actual, :stock_minimo, :id_categoria)';

    $sentencia = $pdo->prepare($sql);
    $sentencia->execute([
        ':codigo'       => $codigo,
        ':nombre'       => $nombre,
        ':descripcion'  => $descripcion !== '' ? $descripcion : null,
        ':precio'       => round((float) $precio, 2),
        ':stock_actual' => $stockActual,
        ':stock_minimo' => $stockMinimo,
        ':id_categoria' => $categoriaId,
    ]);

    unset($_SESSION['form_data']);
    establecer_flash('success', "Producto «{$nombre}» ({$codigo}) registrado correctamente.");
    header('Location: listar_productos.php');
    exit;
} catch (PDOException $error) {
    error_log('Error PDO en guardar_producto.php: ' . $error->getMessage());

    if ((string) $error->getCode() === '23000') {
        establecer_flash('danger', "El código «{$codigo}» ya está registrado en otro producto. Ingrese uno distinto.");
    } else {
        establecer_flash('danger', 'No fue posible guardar el producto. Intente nuevamente.');
    }

    header('Location: crear_producto.php');
    exit;
}