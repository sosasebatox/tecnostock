<?php
declare(strict_types=1);

/**
 * crear_producto.php
 * Formulario para registrar un nuevo producto en el catálogo.
 */

require_once 'verificar_sesion.php';
require_once 'conexion.php';

$categorias = [];
try {
    $sql = 'SELECT id_categoria, nombre FROM categorias WHERE estado = 1 ORDER BY nombre ASC';
    $categorias = $pdo->query($sql)->fetchAll();
} catch (PDOException $error) {
    error_log('Error PDO al cargar categorías en crear_producto.php: ' . $error->getMessage());
    establecer_flash('danger', 'No fue posible cargar las categorías disponibles.');
}

// Recuperar datos previos si hubo un error de validación o código duplicado
$formData = [
    'codigo'       => '',
    'nombre'       => '',
    'descripcion'  => '',
    'id_categoria' => '',
    'precio'       => '',
    'stock_actual' => '0',
    'stock_minimo' => '0',
];

if (isset($_SESSION['form_data']) && is_array($_SESSION['form_data'])) {
    $formData = array_merge($formData, $_SESSION['form_data']);
    unset($_SESSION['form_data']);
}

$tituloPagina = 'Nuevo Producto | TecnoStock';
$paginaActiva = 'crear';
require_once 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h1 class="h3 fw-bold mb-1">Registrar Nuevo Producto</h1>
                <p class="text-secondary mb-0">Complete los datos técnicos y parámetros de stock del artículo.</p>
            </div>
            <a href="listar_productos.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Volver
            </a>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form id="formProducto" action="guardar_producto.php" method="post" novalidate>
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="codigo" class="form-label fw-semibold">Código SKU <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                class="form-control codigo-producto"
                                id="codigo"
                                name="codigo"
                                value="<?= htmlspecialchars((string) $formData['codigo'], ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="TEC-007"
                                maxlength="20"
                                pattern="[A-Za-z0-9-]+"
                                required
                            >
                            <div class="form-text">Solo letras, números y guiones (ej: TEC-007).</div>
                            <div class="invalid-feedback">Ingrese un código válido (solo letras, números y guiones).</div>
                        </div>

                        <div class="col-12 col-md-8">
                            <label for="nombre" class="form-label fw-semibold">Nombre del producto <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                class="form-control"
                                id="nombre"
                                name="nombre"
                                value="<?= htmlspecialchars((string) $formData['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Ej: Audífonos Gamer HyperX Cloud Stinger"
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
                                        <?= (string) $formData['id_categoria'] === (string) $cat['id_categoria'] ? 'selected' : '' ?>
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
                                value="<?= htmlspecialchars((string) $formData['precio'], ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="19990"
                                min="0"
                                step="0.01"
                                required
                            >
                            <div class="invalid-feedback">Ingrese un precio mayor o igual a 0.</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="stock_actual" class="form-label fw-semibold">Stock inicial <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                class="form-control"
                                id="stock_actual"
                                name="stock_actual"
                                value="<?= htmlspecialchars((string) $formData['stock_actual'], ENT_QUOTES, 'UTF-8') ?>"
                                min="0"
                                step="1"
                                required
                            >
                            <div class="invalid-feedback">El stock inicial debe ser un número entero mayor o igual a 0.</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="stock_minimo" class="form-label fw-semibold">Stock mínimo de alerta <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                class="form-control"
                                id="stock_minimo"
                                name="stock_minimo"
                                value="<?= htmlspecialchars((string) $formData['stock_minimo'], ENT_QUOTES, 'UTF-8') ?>"
                                min="0"
                                step="1"
                                required
                            >
                            <div class="invalid-feedback">El stock mínimo debe ser un número entero mayor o igual a 0.</div>
                        </div>

                        <div class="col-12">
                            <label for="descripcion" class="form-label fw-semibold">Descripción (opcional)</label>
                            <textarea
                                class="form-control"
                                id="descripcion"
                                name="descripcion"
                                rows="3"
                                maxlength="255"
                                placeholder="Especificaciones técnicas, modelo, compatibilidad..."
                            ><?= htmlspecialchars((string) $formData['descripcion'], ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="col-12 d-flex justify-content-end gap-2 pt-2">
                            <a href="listar_productos.php" class="btn btn-outline-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-save me-1" aria-hidden="true"></i>Guardar Producto
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>