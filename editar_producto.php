<?php
declare(strict_types=1);

/**
 * editar_producto.php
 * Formulario para modificar los datos y parámetros de un producto existente.
 */

require_once 'verificar_sesion.php';
require_once 'conexion.php';

$idProducto = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($idProducto === false || $idProducto === null || $idProducto < 1) {
    establecer_flash('danger', 'Identificador de producto inválido.');
    header('Location: listar_productos.php');
    exit;
}

$producto = null;
$categorias = [];

try {
    $stmtProd = $pdo->prepare(
        'SELECT id_producto, codigo, nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria
         FROM productos
         WHERE id_producto = :id
         LIMIT 1'
    );
    $stmtProd->execute([':id' => $idProducto]);
    $producto = $stmtProd->fetch();

    if (!$producto) {
        establecer_flash('warning', 'El producto solicitado no existe.');
        header('Location: listar_productos.php');
        exit;
    }

    // Cargar categorías activas más la categoría actual del producto por si estuviera inactiva
    $stmtCat = $pdo->prepare(
        'SELECT id_categoria, nombre
         FROM categorias
         WHERE estado = 1 OR id_categoria = :id_cat_actual
         ORDER BY nombre ASC'
    );
    $stmtCat->execute([':id_cat_actual' => (int) $producto['id_categoria']]);
    $categorias = $stmtCat->fetchAll();
} catch (PDOException $error) {
    error_log('Error PDO en editar_producto.php: ' . $error->getMessage());
    establecer_flash('danger', 'No fue posible cargar los datos del producto.');
    header('Location: listar_productos.php');
    exit;
}

$tituloPagina = 'Editar Producto | TecnoStock';
$paginaActiva = 'productos';
require_once 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h1 class="h3 fw-bold mb-1">Editar Producto</h1>
                <p class="text-secondary mb-0">
                    Modificando <span class="codigo-producto"><?= htmlspecialchars($producto['codigo'], ENT_QUOTES, 'UTF-8') ?></span>
                </p>
            </div>
            <a href="listar_productos.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Volver
            </a>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form id="formProducto" action="actualizar_producto.php" method="post" novalidate>
                    <input type="hidden" name="id_producto" value="<?= (int) $producto['id_producto'] ?>">

                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="codigo" class="form-label fw-semibold">Código SKU <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                class="form-control codigo-producto"
                                id="codigo"
                                name="codigo"
                                value="<?= htmlspecialchars($producto['codigo'], ENT_QUOTES, 'UTF-8') ?>"
                                maxlength="20"
                                pattern="[A-Za-z0-9-]+"
                                required
                            >
                            <div class="invalid-feedback">Ingrese un código válido (solo letras, números y guiones).</div>
                        </div>

                        <div class="col-12 col-md-8">
                            <label for="nombre" class="form-label fw-semibold">Nombre del producto <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                class="form-control"
                                id="nombre"
                                name="nombre"
                                value="<?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                minlength="3"
                                maxlength="100"
                                required
                            >
                            <div class="invalid-feedback">El nombre debe contener entre 3 y 100 caracteres.</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="id_categoria" class="form-label fw-semibold">Categoría <span class="text-danger">*</span></label>
                            <select class="form-select" id="id_categoria" name="id_categoria" required>
                                <option value="">Seleccione una categoría...</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option
                                        value="<?= (int) $cat['id_categoria'] ?>"
                                        <?= (int) $producto['id_categoria'] === (int) $cat['id_categoria'] ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Seleccione una categoría válida.</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="precio" class="form-label fw-semibold">Precio unitario ($) <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                class="form-control"
                                id="precio"
                                name="precio"
                                value="<?= htmlspecialchars((string) $producto['precio'], ENT_QUOTES, 'UTF-8') ?>"
                                min="0"
                                step="0.01"
                                required
                            >
                            <div class="invalid-feedback">Ingrese un precio mayor o igual a 0.</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="stock_actual" class="form-label fw-semibold">Stock actual <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                class="form-control"
                                id="stock_actual"
                                name="stock_actual"
                                value="<?= (int) $producto['stock_actual'] ?>"
                                min="0"
                                step="1"
                                required
                            >
                            <div class="form-text">Para trazabilidad auditada, use también el módulo de Movimientos.</div>
                            <div class="invalid-feedback">El stock actual debe ser un entero mayor o igual a 0.</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="stock_minimo" class="form-label fw-semibold">Stock mínimo de alerta <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                class="form-control"
                                id="stock_minimo"
                                name="stock_minimo"
                                value="<?= (int) $producto['stock_minimo'] ?>"
                                min="0"
                                step="1"
                                required
                            >
                            <div class="invalid-feedback">El stock mínimo debe ser un entero mayor o igual a 0.</div>
                        </div>

                        <div class="col-12">
                            <label for="descripcion" class="form-label fw-semibold">Descripción (opcional)</label>
                            <textarea
                                class="form-control"
                                id="descripcion"
                                name="descripcion"
                                rows="3"
                                maxlength="255"
                            ><?= htmlspecialchars((string) ($producto['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="col-12 d-flex justify-content-end gap-2 pt-2">
                            <a href="listar_productos.php" class="btn btn-outline-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-check-lg me-1" aria-hidden="true"></i>Guardar Cambios
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>